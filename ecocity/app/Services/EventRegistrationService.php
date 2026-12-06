<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\NotEnoughSeatsException;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationMember;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Notifications\EcoCityNotification;
use App\Support\DateTimeHelper;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class EventRegistrationService
{
    public function __construct(
        private readonly WaitlistService $waitlist,
        private readonly AuditService $audit,
        private readonly StatisticsService $stats,
    ) {}

    public function registerTeam(Event $event, User $captain): EventRegistration
    {
        $team = $this->resolveCaptainTeam($captain);

        return DB::transaction(function () use ($event, $team, $captain): EventRegistration {
            /** @var Event $lockedEvent */
            $lockedEvent = Event::where('id', $event->id)->lockForUpdate()->firstOrFail();

            $activeMembers = $this->validateRegistrationEligibility($lockedEvent, $team);
            $memberCount = $activeMembers->count();

            $occupied = (int) EventRegistration::query()
                ->where('event_id', $lockedEvent->id)
                ->where('status', RegistrationStatus::Confirmed->value)
                ->sum('team_size');

            $available = max(0, $lockedEvent->max_participants - $occupied);
            if ($memberCount > $available) {
                throw new NotEnoughSeatsException(__('ecocity.not_enough_seats', [
                    'required' => $memberCount,
                    'available' => $available,
                ]));
            }

            $registration = new EventRegistration([
                'event_id' => $lockedEvent->id,
                'team_id' => $team->id,
                'team_size' => $memberCount,
                'confirmed_at' => now('UTC'),
            ]);
            $registration->status = RegistrationStatus::Confirmed;
            $registration->save();

            foreach ($activeMembers as $member) {
                EventRegistrationMember::create([
                    'event_registration_id' => $registration->id,
                    'user_id' => $member->user_id,
                ]);

                if ($member->user) {
                    $member->user->notify(new EcoCityNotification(
                        'Регистрация команды подтверждена',
                        "Команда «{$team->name}» зарегистрирована на мероприятие «{$lockedEvent->title}».",
                        "/events/{$lockedEvent->id}",
                        'registrations'
                    ));
                }
            }

            $this->audit->log(
                'team_registered_for_event',
                $captain,
                'EventRegistration',
                $registration->id,
                null,
                ['event_id' => $lockedEvent->id, 'team_id' => $team->id, 'team_size' => $memberCount]
            );

            return $registration;
        });
    }

    public function joinWaitlist(Event $event, User $captain): EventRegistration
    {
        $team = $this->resolveCaptainTeam($captain);

        return DB::transaction(function () use ($event, $team, $captain): EventRegistration {
            /** @var Event $lockedEvent */
            $lockedEvent = Event::where('id', $event->id)->lockForUpdate()->firstOrFail();

            $activeMembers = $this->validateRegistrationEligibility($lockedEvent, $team);
            $memberCount = $activeMembers->count();

            $registration = new EventRegistration([
                'event_id' => $lockedEvent->id,
                'team_id' => $team->id,
                'team_size' => $memberCount,
                'waitlisted_at' => now('UTC'),
            ]);
            $registration->status = RegistrationStatus::Waitlisted;
            $registration->save();

            $this->audit->log(
                'team_waitlisted_for_event',
                $captain,
                'EventRegistration',
                $registration->id,
                null,
                ['event_id' => $lockedEvent->id, 'team_id' => $team->id, 'team_size' => $memberCount]
            );

            return $registration;
        });
    }

    public function cancelRegistration(Event $event, User $captain): void
    {
        $team = $this->resolveCaptainTeam($captain);

        DB::transaction(function () use ($event, $team, $captain): void {
            /** @var Event $lockedEvent */
            $lockedEvent = Event::where('id', $event->id)->lockForUpdate()->firstOrFail();

            if (! $lockedEvent->isRegistrationPeriodActive()) {
                throw new DomainException(__('ecocity.registration_closed', ['event' => $lockedEvent->title]));
            }

            /** @var EventRegistration|null $registration */
            $registration = EventRegistration::query()
                ->where('event_id', $lockedEvent->id)
                ->where('team_id', $team->id)
                ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlisted->value])
                ->lockForUpdate()
                ->first();

            if (! $registration) {
                throw new DomainException('У команды нет действующей регистрации на это мероприятие.');
            }

            $oldStatus = $registration->status->value;
            $wasConfirmed = $registration->status === RegistrationStatus::Confirmed;

            $registration->status = RegistrationStatus::CancelledByTeam;
            $registration->cancelled_at = now('UTC');
            $registration->save();

            if ($wasConfirmed) {
                EventRegistrationMember::where('event_registration_id', $registration->id)->delete();
                $this->waitlist->processForLockedEvent($lockedEvent);
            }

            $this->audit->log(
                'team_registration_cancelled',
                $captain,
                'EventRegistration',
                $registration->id,
                ['status' => $oldStatus],
                ['status' => RegistrationStatus::CancelledByTeam->value]
            );
        });
    }

    public function excludeTeamByAdmin(Event $event, EventRegistration $registration, User $admin, string $reason): void
    {
        DB::transaction(function () use ($event, $registration, $admin, $reason): void {
            /** @var Event $lockedEvent */
            $lockedEvent = Event::where('id', $event->id)->lockForUpdate()->firstOrFail();

            /** @var EventRegistration $lockedReg */
            $lockedReg = EventRegistration::with('team.activeMembers.user')
                ->where('id', $registration->id)
                ->where('event_id', $lockedEvent->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedReg->status->isActive()) {
                throw new DomainException('Регистрация уже не является действующей.');
            }

            $oldStatus = $lockedReg->status->value;
            $wasConfirmed = $lockedReg->status === RegistrationStatus::Confirmed;

            $lockedReg->status = RegistrationStatus::ExcludedByAdmin;
            $lockedReg->exclusion_reason = trim($reason);
            $lockedReg->cancelled_at = now('UTC');
            $lockedReg->save();

            if ($wasConfirmed) {
                EventRegistrationMember::where('event_registration_id', $lockedReg->id)->delete();
            }

            if ($lockedReg->team) {
                foreach ($lockedReg->team->activeMembers as $member) {
                    if ($member->user) {
                        $member->user->notify(new EcoCityNotification(
                            'Команда исключена из мероприятия',
                            "Команда «{$lockedReg->team->name}» исключена из мероприятия «{$lockedEvent->title}». Причина: {$lockedReg->exclusion_reason}",
                            "/events/{$lockedEvent->id}",
                            'registrations'
                        ));
                    }
                }
            }

            if ($wasConfirmed) {
                $this->waitlist->processForLockedEvent($lockedEvent);
            }

            $this->audit->log(
                'team_excluded_from_event',
                $admin,
                'EventRegistration',
                $lockedReg->id,
                ['status' => $oldStatus],
                ['status' => RegistrationStatus::ExcludedByAdmin->value, 'reason' => $lockedReg->exclusion_reason]
            );
        });
    }

    /**
     * Сохранить отметки присутствия участников завершённого мероприятия.
     *
     * @param  list<int>  $attendedMemberIds
     */
    public function saveAttendance(Event $event, User $admin, array $attendedMemberIds): void
    {
        if (! $event->isAttendanceEditable()) {
            throw new DomainException('Отметка присутствия недоступна (мероприятие не завершено или истёк 7-дневный срок).');
        }

        $idSet = array_map('intval', $attendedMemberIds);
        $now = now('UTC');

        DB::transaction(function () use ($event, $admin, $idSet, $now): void {
            $members = EventRegistrationMember::query()
                ->whereHas('registration', function ($q) use ($event): void {
                    $q->where('event_id', $event->id)
                        ->where('status', RegistrationStatus::Confirmed->value);
                })
                ->lockForUpdate()
                ->get();

            foreach ($members as $member) {
                $member->attended = in_array($member->id, $idSet, true);
                $member->marked_at = $now;
                $member->marked_by = $admin->id;
                $member->save();
            }

            $this->audit->log(
                'attendance_saved',
                $admin,
                'Event',
                $event->id,
                null,
                ['attended_count' => count($idSet)]
            );
        });

        $this->stats->invalidate();
    }

    private function resolveCaptainTeam(User $captain): Team
    {
        if ($captain->isAdmin()) {
            throw new DomainException('Администратор не может регистрировать команды.');
        }

        $membership = $captain->activeMembership()->with('team')->first();
        if (! $membership || ! $membership->is_captain || ! $membership->team || $membership->team->isDisbanded()) {
            throw new DomainException('Регистрировать команду на мероприятие может только капитан действующей команды.');
        }

        return $membership->team;
    }

    /**
     * @return Collection<int, TeamMember>
     */
    private function validateRegistrationEligibility(Event $lockedEvent, Team $team)
    {
        $now = now('UTC');

        if ($lockedEvent->status !== EventStatus::RegistrationOpen) {
            throw new DomainException(__('ecocity.registration_closed', ['event' => $lockedEvent->title]));
        }

        if ($lockedEvent->registration_starts_at->greaterThan($now)) {
            throw new DomainException(__('ecocity.registration_not_started', [
                'event' => $lockedEvent->title,
                'datetime' => DateTimeHelper::formatAlmaty($lockedEvent->registration_starts_at),
            ]));
        }

        if ($lockedEvent->registration_ends_at->lessThan($now)) {
            throw new DomainException(__('ecocity.registration_closed', ['event' => $lockedEvent->title]));
        }

        $duplicate = EventRegistration::query()
            ->where('event_id', $lockedEvent->id)
            ->where('team_id', $team->id)
            ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlisted->value])
            ->exists();

        if ($duplicate) {
            throw new DomainException(__('ecocity.duplicate_registration', ['team' => $team->name]));
        }

        $activeMembers = TeamMember::with('user')
            ->where('team_id', $team->id)
            ->whereNull('left_at')
            ->lockForUpdate()
            ->get();

        $minTeamSize = (int) config('ecocity.min_team_size', 2);
        if ($activeMembers->count() < $minTeamSize) {
            throw new DomainException(__('ecocity.too_few_members', ['min' => $minTeamSize]));
        }

        $overlapping = EventRegistration::query()
            ->with('event')
            ->where('team_id', $team->id)
            ->where('event_id', '!=', $lockedEvent->id)
            ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlisted->value])
            ->whereHas('event', function ($q) use ($lockedEvent): void {
                $q->whereIn('status', [EventStatus::RegistrationOpen->value, EventStatus::RegistrationClosed->value])
                    ->where('starts_at', '<', $lockedEvent->ends_at)
                    ->where('ends_at', '>', $lockedEvent->starts_at);
            })
            ->first();

        if ($overlapping) {
            throw new DomainException(__('ecocity.schedule_overlap', [
                'team' => $team->name,
                'event' => $overlapping->event->title,
            ]));
        }

        return $activeMembers;
    }
}
