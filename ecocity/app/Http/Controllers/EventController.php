<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\EventRequest;
use App\Http\Requests\EventStatusRequest;
use App\Models\Direction;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Notifications\EcoCityNotification;
use App\Services\AuditService;
use App\Services\EventImageService;
use App\Services\EventStatusService;
use App\Services\WaitlistService;
use App\Support\DateTimeHelper;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;

class EventController extends Controller
{
    public function __construct(
        private readonly EventImageService $imageService,
        private readonly EventStatusService $statusService,
        private readonly WaitlistService $waitlistService,
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $isAdmin = $user?->isAdmin() ?? false;

        $directionId = $request->query('direction_id', '');
        $status = $request->query('status', '');
        $dateFrom = $request->query('date_from', '');
        $dateTo = $request->query('date_to', '');
        $search = trim((string) $request->query('search', ''));
        $hasFreeSlots = $request->boolean('has_free_slots');
        $sort = $request->query('sort', 'date');

        $query = Event::query()
            ->with('direction')
            ->withSum([
                'registrations as occupied_seats' => fn ($q) => $q->where('status', RegistrationStatus::Confirmed->value),
            ], 'team_size');

        if (! $isAdmin) {
            $query->where('status', '!=', EventStatus::Draft->value);
        }

        if ($directionId !== '') {
            $query->where('direction_id', (int) $directionId);
        }

        if ($status !== '' && ($isAdmin || $status !== EventStatus::Draft->value)) {
            $query->where('status', $status);
        }

        if ($dateFrom !== '') {
            $fromUtc = DateTimeHelper::parseAlmatyToUtc($dateFrom.' 00:00:00');
            if ($fromUtc) {
                $query->where('starts_at', '>=', $fromUtc);
            }
        }

        if ($dateTo !== '') {
            $toUtc = DateTimeHelper::parseAlmatyToUtc($dateTo.' 23:59:59');
            if ($toUtc) {
                $query->where('starts_at', '<=', $toUtc);
            }
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if ($hasFreeSlots) {
            $query->whereRaw('max_participants > COALESCE((SELECT SUM(team_size) FROM event_registrations WHERE event_registrations.event_id = events.id AND event_registrations.status = ?), 0)', [RegistrationStatus::Confirmed->value]);
        }

        if ($sort === 'free_seats') {
            $query->orderByRaw('(max_participants - COALESCE((SELECT SUM(team_size) FROM event_registrations WHERE event_registrations.event_id = events.id AND event_registrations.status = ?), 0)) DESC', [RegistrationStatus::Confirmed->value])
                ->orderBy('starts_at');
        } else {
            $nowUtc = now('UTC')->format('Y-m-d H:i:s');
            $query->orderByRaw('(starts_at >= ?) DESC, CASE WHEN starts_at >= ? THEN starts_at END ASC, CASE WHEN starts_at < ? THEN starts_at END DESC', [$nowUtc, $nowUtc, $nowUtc]);
        }

        $events = $query->paginate(9)->withQueryString();

        // Для капитана команды загружаем статусы регистраций его команды одним запросом
        $teamRegistrations = collect();
        $captainTeam = null;
        if ($user && ! $isAdmin) {
            $membership = $user->activeMembership()->with('team')->first();
            if ($membership && $membership->is_captain && $membership->team) {
                $captainTeam = $membership->team;
                $eventIds = $events->pluck('id')->all();
                if (! empty($eventIds)) {
                    $teamRegistrations = EventRegistration::query()
                        ->where('team_id', $captainTeam->id)
                        ->whereIn('event_id', $eventIds)
                        ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlisted->value])
                        ->get()
                        ->keyBy('event_id');
                }
            }
        }

        $availableStatuses = $isAdmin
            ? EventStatus::cases()
            : array_values(array_filter(EventStatus::cases(), fn (EventStatus $s) => $s !== EventStatus::Draft));

        return view('events.index', [
            'events' => $events,
            'directions' => Direction::orderBy('id')->get(),
            'statuses' => $availableStatuses,
            'directionId' => $directionId,
            'status' => $status,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'search' => $search,
            'hasFreeSlots' => $hasFreeSlots,
            'sort' => $sort,
            'teamRegistrations' => $teamRegistrations,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Event::class);

        return view('events.create', [
            'directions' => Direction::orderBy('id')->get(),
        ]);
    }

    public function store(EventRequest $request): RedirectResponse
    {
        Gate::authorize('create', Event::class);

        $images = ['thumb' => null, 'full' => null];
        if ($request->hasFile('image')) {
            try {
                $images = $this->imageService->processAndStore($request->file('image'));
            } catch (InvalidArgumentException $e) {
                return back()->withInput()->withErrors(['image' => $e->getMessage()]);
            }
        }

        $data = $request->validated();
        $event = new Event([
            'title' => trim($data['title']),
            'direction_id' => (int) $data['direction_id'],
            'description' => trim($data['description']),
            'starts_at' => DateTimeHelper::parseAlmatyToUtc($data['starts_at']),
            'ends_at' => DateTimeHelper::parseAlmatyToUtc($data['ends_at']),
            'location' => trim($data['location']),
            'max_participants' => (int) $data['max_participants'],
            'registration_starts_at' => DateTimeHelper::parseAlmatyToUtc($data['registration_starts_at']),
            'registration_ends_at' => DateTimeHelper::parseAlmatyToUtc($data['registration_ends_at']),
            'image_thumb' => $images['thumb'],
            'image_full' => $images['full'],
            'version' => 1,
            'created_by' => $request->user()->id,
        ]);
        $event->status = EventStatus::Draft;
        $event->save();

        $this->audit->log('event_created', $request->user(), 'Event', $event->id, null, ['title' => $event->title]);

        return redirect()->route('events.show', $event->id)
            ->with('success', 'Мероприятие создано в статусе «Черновик».');
    }

    public function show(Request $request, Event $event): View
    {
        $user = $request->user();
        if ($event->status === EventStatus::Draft && ! ($user?->isAdmin() ?? false)) {
            abort(404);
        }

        $isAdmin = $user?->isAdmin() ?? false;

        $event->load([
            'direction',
            'confirmedRegistrations.team',
        ])->loadCount('waitlistedRegistrations');

        $allRegistrations = $isAdmin
            ? $event->registrations()->with(['team', 'members.user'])->orderBy('created_at')->get()
            : collect();

        $statusHistories = $isAdmin
            ? $event->statusHistories()->with('actor')->get()
            : collect();

        $userTeam = null;
        $isCaptain = false;
        $teamActiveReg = null;
        $waitlistPosition = null;
        $userInSnapshot = false;

        if ($user && ! $isAdmin) {
            $membership = $user->activeMembership()->with('team.activeMembers')->first();
            if ($membership && $membership->team) {
                $userTeam = $membership->team;
                $isCaptain = $membership->is_captain;
                $teamActiveReg = EventRegistration::query()
                    ->where('event_id', $event->id)
                    ->where('team_id', $userTeam->id)
                    ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlisted->value])
                    ->first();

                if ($teamActiveReg && $teamActiveReg->status === RegistrationStatus::Waitlisted) {
                    $waitlistPosition = EventRegistration::query()
                        ->where('event_id', $event->id)
                        ->where('status', RegistrationStatus::Waitlisted->value)
                        ->where(function ($q) use ($teamActiveReg): void {
                            $q->where('waitlisted_at', '<', $teamActiveReg->waitlisted_at)
                                ->orWhere(function ($q2) use ($teamActiveReg): void {
                                    $q2->where('waitlisted_at', '=', $teamActiveReg->waitlisted_at)
                                        ->where('id', '<=', $teamActiveReg->id);
                                });
                        })
                        ->count();
                }

                if ($teamActiveReg && $teamActiveReg->status === RegistrationStatus::Confirmed) {
                    $userInSnapshot = $teamActiveReg->members()->where('user_id', $user->id)->exists();
                }
            }
        }

        $plainDesc = trim(preg_replace('/\s+/u', ' ', strip_tags($event->description)) ?? '');
        $metaDescription = Str::limit($plainDesc, 160, '…');

        return view('events.show', [
            'event' => $event,
            'isAdmin' => $isAdmin,
            'allRegistrations' => $allRegistrations,
            'statusHistories' => $statusHistories,
            'userTeam' => $userTeam,
            'isCaptain' => $isCaptain,
            'teamActiveReg' => $teamActiveReg,
            'waitlistPosition' => $waitlistPosition,
            'userInSnapshot' => $userInSnapshot,
            'metaDescription' => $metaDescription,
            'minTeamSize' => (int) config('ecocity.min_team_size', 2),
        ]);
    }

    public function edit(Event $event): View
    {
        Gate::authorize('update', $event);

        return view('events.edit', [
            'event' => $event,
            'directions' => Direction::orderBy('id')->get(),
        ]);
    }

    public function update(EventRequest $request, Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $data = $request->validated();
        $submittedVersion = (int) ($data['version'] ?? 0);

        $newImages = null;
        if ($request->hasFile('image')) {
            try {
                $newImages = $this->imageService->processAndStore($request->file('image'));
            } catch (InvalidArgumentException $e) {
                return back()->withInput()->withErrors(['image' => $e->getMessage()]);
            }
        }

        try {
            DB::transaction(function () use ($event, $data, $submittedVersion, $newImages, $request): void {
                /** @var Event $locked */
                $locked = Event::where('id', $event->id)->lockForUpdate()->firstOrFail();

                if ($locked->version !== $submittedVersion) {
                    throw new DomainException(__('ecocity.optimistic_lock'));
                }

                $newStarts = DateTimeHelper::parseAlmatyToUtc($data['starts_at']);
                $newEnds = DateTimeHelper::parseAlmatyToUtc($data['ends_at']);
                $newRegStarts = DateTimeHelper::parseAlmatyToUtc($data['registration_starts_at']);
                $newRegEnds = DateTimeHelper::parseAlmatyToUtc($data['registration_ends_at']);
                $newMax = (int) $data['max_participants'];
                $newLocation = trim($data['location']);

                $occupied = (int) $locked->confirmedRegistrations()->sum('team_size');

                if (in_array($locked->status, [EventStatus::RegistrationOpen, EventStatus::RegistrationClosed], true)) {
                    if ($newMax < $occupied) {
                        throw new DomainException("Нельзя уменьшить лимит участников ({$newMax}) ниже текущего числа занятых мест ({$occupied}).");
                    }
                }

                if (in_array($locked->status, [EventStatus::RegistrationClosed, EventStatus::Completed, EventStatus::Cancelled], true)) {
                    $datesChanged = ! $locked->starts_at->equalTo($newStarts) || ! $locked->ends_at->equalTo($newEnds);
                    if ($datesChanged || $newMax !== $locked->max_participants) {
                        throw new DomainException('В текущем статусе нельзя изменять дату/время проведения или максимальное количество участников.');
                    }
                }

                $scheduleOrLocationChanged = ! $locked->starts_at->equalTo($newStarts)
                    || ! $locked->ends_at->equalTo($newEnds)
                    || $locked->location !== $newLocation;

                $oldMax = $locked->max_participants;
                $oldValues = $locked->only(['title', 'location', 'max_participants']);

                $locked->title = trim($data['title']);
                $locked->direction_id = (int) $data['direction_id'];
                $locked->description = trim($data['description']);
                $locked->starts_at = $newStarts;
                $locked->ends_at = $newEnds;
                $locked->location = $newLocation;
                $locked->max_participants = $newMax;
                $locked->registration_starts_at = $newRegStarts;
                $locked->registration_ends_at = $newRegEnds;

                if ($request->boolean('remove_image') && ! $newImages) {
                    $this->imageService->delete($locked->image_thumb, $locked->image_full);
                    $locked->image_thumb = null;
                    $locked->image_full = null;
                } elseif ($newImages) {
                    $this->imageService->delete($locked->image_thumb, $locked->image_full);
                    $locked->image_thumb = $newImages['thumb'];
                    $locked->image_full = $newImages['full'];
                }

                $locked->version = $locked->version + 1;
                $locked->save();

                if ($locked->status === EventStatus::RegistrationOpen && $newMax > $oldMax) {
                    $this->waitlistService->processForLockedEvent($locked);
                }

                if ($scheduleOrLocationChanged) {
                    $confirmedRegs = $locked->confirmedRegistrations()->with('members.user')->get();
                    $notifiedIds = [];
                    foreach ($confirmedRegs as $reg) {
                        foreach ($reg->members as $member) {
                            if ($member->user && ! in_array($member->user->id, $notifiedIds, true)) {
                                $notifiedIds[] = $member->user->id;
                                $member->user->notify(new EcoCityNotification(
                                    'Изменены детали мероприятия',
                                    "Обновлены дата, время или адрес мероприятия «{$locked->title}».",
                                    "/events/{$locked->id}",
                                    'events'
                                ));
                            }
                        }
                    }
                }

                $this->audit->log('event_updated', $request->user(), 'Event', $locked->id, $oldValues, $locked->only(['title', 'location', 'max_participants']));
            });
        } catch (DomainException $e) {
            if ($newImages) {
                $this->imageService->delete($newImages['thumb'], $newImages['full']);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', $event->id)
            ->with('success', 'Мероприятие успешно обновлено.');
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('delete', $event);

        $this->imageService->delete($event->image_thumb, $event->image_full);
        $this->audit->log('event_deleted', $request->user(), 'Event', $event->id, ['title' => $event->title]);
        $event->delete();

        return redirect()->route('events.index')
            ->with('success', 'Черновик мероприятия удалён.');
    }

    public function changeStatus(EventStatusRequest $request, Event $event): RedirectResponse
    {
        Gate::authorize('changeStatus', $event);

        $targetStatus = EventStatus::from($request->validated('status'));

        try {
            $this->statusService->changeStatus($event, $targetStatus, $request->user(), $request->validated('comment'));
        } catch (DomainException $e) {
            return redirect()->route('events.show', $event->id)->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', $event->id)
            ->with('success', "Статус мероприятия изменён на «{$targetStatus->label()}».");
    }
}
