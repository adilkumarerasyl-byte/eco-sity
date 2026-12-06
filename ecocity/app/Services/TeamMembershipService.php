<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\JoinRequestStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TeamLeaveReason;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationMember;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\TeamMember;
use App\Models\User;
use App\Notifications\EcoCityNotification;
use App\Support\DateTimeHelper;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class TeamMembershipService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly WaitlistService $waitlist,
    ) {}

    public function createTeam(User $creator, string $name, ?string $description): Team
    {
        if ($creator->isAdmin()) {
            throw new DomainException('Администратор не может состоять в командах.');
        }

        return DB::transaction(function () use ($creator, $name, $description): Team {
            $existing = $creator->activeMembership()->with('team')->first();
            if ($existing) {
                throw new DomainException(__('ecocity.already_in_team', ['team' => $existing->team->name]));
            }

            $normalized = $this->normalizeTeamName($name);
            $duplicate = Team::query()
                ->whereNull('disbanded_at')
                ->whereRaw("LOWER(REGEXP_REPLACE(TRIM(name), '[[:space:]]+', ' ')) = ?", [$normalized])
                ->exists();

            if ($duplicate) {
                throw new DomainException('Команда с таким названием уже существует.');
            }

            $team = Team::create([
                'name' => trim($name),
                'description' => $description !== null ? trim($description) : null,
                'captain_id' => $creator->id,
            ]);

            TeamMember::create([
                'team_id' => $team->id,
                'user_id' => $creator->id,
                'is_captain' => true,
                'joined_at' => now('UTC'),
            ]);

            $this->cancelOtherPendingRequests($creator, $team->id);

            $this->audit->log('team_created', $creator, 'Team', $team->id, null, ['name' => $team->name]);

            return $team;
        });
    }

    public function updateTeam(Team $team, User $actor, string $name, ?string $description): Team
    {
        return DB::transaction(function () use ($team, $actor, $name, $description): Team {
            $normalized = $this->normalizeTeamName($name);
            $duplicate = Team::query()
                ->whereNull('disbanded_at')
                ->where('id', '!=', $team->id)
                ->whereRaw("LOWER(REGEXP_REPLACE(TRIM(name), '[[:space:]]+', ' ')) = ?", [$normalized])
                ->exists();

            if ($duplicate) {
                throw new DomainException('Команда с таким названием уже существует.');
            }

            $old = $team->only(['name', 'description']);
            $team->update([
                'name' => trim($name),
                'description' => $description !== null ? trim($description) : null,
            ]);

            $this->audit->log('team_updated', $actor, 'Team', $team->id, $old, $team->only(['name', 'description']));

            return $team;
        });
    }

    public function submitJoinRequest(Team $team, User $user, ?string $comment = null): TeamJoinRequest
    {
        if ($user->isAdmin()) {
            throw new DomainException('Администратор не может состоять в командах.');
        }

        if ($team->isDisbanded()) {
            throw new DomainException('Команда расформирована.');
        }

        $membership = $user->activeMembership()->with('team')->first();
        if ($membership) {
            throw new DomainException(__('ecocity.already_in_team', ['team' => $membership->team->name]));
        }

        $maxSize = (int) config('ecocity.max_team_size', 10);
        if ($team->activeMembers()->count() >= $maxSize) {
            throw new DomainException(__('ecocity.team_full', ['team' => $team->name, 'max' => $maxSize]));
        }

        $pending = TeamJoinRequest::where('team_id', $team->id)
            ->where('user_id', $user->id)
            ->where('status', JoinRequestStatus::Pending->value)
            ->exists();

        if ($pending) {
            throw new DomainException('Вы уже подали заявку в эту команду.');
        }

        $cooldownHours = (int) config('ecocity.reapply_cooldown_hours', 24);
        $lastRejected = TeamJoinRequest::where('team_id', $team->id)
            ->where('user_id', $user->id)
            ->where('status', JoinRequestStatus::Rejected->value)
            ->orderByDesc('reviewed_at')
            ->first();

        if ($lastRejected && $lastRejected->reviewed_at) {
            $unlockAt = $lastRejected->reviewed_at->copy()->addHours($cooldownHours);
            if ($unlockAt->isFuture()) {
                throw new DomainException(__('ecocity.reapply_cooldown', [
                    'team' => $team->name,
                    'datetime' => DateTimeHelper::formatAlmaty($unlockAt),
                ]));
            }
        }

        $request = new TeamJoinRequest([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'comment' => $comment !== null ? trim($comment) : null,
        ]);
        $request->status = JoinRequestStatus::Pending;
        $request->save();

        if ($team->captain) {
            $team->captain->notify(new EcoCityNotification(
                'Новая заявка на вступление в команду',
                "Пользователь {$user->name} подал заявку в команду «{$team->name}».",
                "/teams/{$team->id}",
                'teams'
            ));
        }

        return $request;
    }

    public function withdrawJoinRequest(TeamJoinRequest $joinRequest, User $user): void
    {
        if ($joinRequest->user_id !== $user->id) {
            abort(403);
        }

        if ($joinRequest->status !== JoinRequestStatus::Pending) {
            throw new DomainException('Отозвать можно только заявку на рассмотрении.');
        }

        $joinRequest->status = JoinRequestStatus::Withdrawn;
        $joinRequest->save();
    }

    public function approveJoinRequest(TeamJoinRequest $joinRequest, User $captain): void
    {
        DB::transaction(function () use ($joinRequest, $captain): void {
            /** @var TeamJoinRequest $locked */
            $locked = TeamJoinRequest::where('id', $joinRequest->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== JoinRequestStatus::Pending) {
                throw new DomainException('Заявка уже рассмотрена.');
            }

            /** @var Team $team */
            $team = Team::where('id', $locked->team_id)->lockForUpdate()->firstOrFail();
            /** @var User $applicant */
            $applicant = User::where('id', $locked->user_id)->lockForUpdate()->firstOrFail();

            $this->addMemberToLockedTeam($team, $applicant);

            $locked->status = JoinRequestStatus::Approved;
            $locked->reviewed_by = $captain->id;
            $locked->reviewed_at = now('UTC');
            $locked->save();

            $this->cancelOtherPendingRequests($applicant, $team->id);

            $applicant->notify(new EcoCityNotification(
                'Заявка в команду одобрена',
                "Ваша заявка на вступление в команду «{$team->name}» одобрена.",
                "/teams/{$team->id}",
                'teams'
            ));

            $this->audit->log('team_request_approved', $captain, 'TeamJoinRequest', $locked->id, null, ['user_id' => $applicant->id, 'team_id' => $team->id]);
        });
    }

    public function rejectJoinRequest(TeamJoinRequest $joinRequest, User $captain, ?string $comment = null): void
    {
        DB::transaction(function () use ($joinRequest, $captain, $comment): void {
            /** @var TeamJoinRequest $locked */
            $locked = TeamJoinRequest::where('id', $joinRequest->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== JoinRequestStatus::Pending) {
                throw new DomainException('Заявка уже рассмотрена.');
            }

            $locked->status = JoinRequestStatus::Rejected;
            $locked->comment = $comment !== null && trim($comment) !== '' ? trim($comment) : $locked->comment;
            $locked->reviewed_by = $captain->id;
            $locked->reviewed_at = now('UTC');
            $locked->save();

            if ($locked->user) {
                $locked->user->notify(new EcoCityNotification(
                    'Заявка в команду отклонена',
                    "Ваша заявка на вступление в команду «{$locked->team->name}» отклонена.",
                    '/teams',
                    'teams'
                ));
            }

            $this->audit->log('team_request_rejected', $captain, 'TeamJoinRequest', $locked->id);
        });
    }

    /**
     * Добавить участника в заблокированную (FOR UPDATE) команду с проверками раздела 8.4.
     */
    public function addMemberToLockedTeam(Team $team, User $user): void
    {
        if ($user->isAdmin()) {
            throw new DomainException('Администратор не может состоять в командах.');
        }

        if ($team->isDisbanded()) {
            throw new DomainException('Команда расформирована.');
        }

        $existing = $user->activeMembership()->with('team')->first();
        if ($existing) {
            throw new DomainException(__('ecocity.already_in_team', ['team' => $existing->team->name]));
        }

        $activeMembers = TeamMember::where('team_id', $team->id)->whereNull('left_at')->lockForUpdate()->get();
        $maxSize = (int) config('ecocity.max_team_size', 10);
        if ($activeMembers->count() >= $maxSize) {
            throw new DomainException(__('ecocity.team_full', ['team' => $team->name, 'max' => $maxSize]));
        }

        $newSize = $activeMembers->count() + 1;

        // Проверки раздела 8.4 для всех действующих регистраций команды
        $this->syncRegistrationsOnMemberAdded($team, $user, $newSize);

        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'is_captain' => false,
            'joined_at' => now('UTC'),
        ]);
    }

    public function kickMember(Team $team, User $captain, User $target): void
    {
        if ($captain->id === $target->id) {
            throw new DomainException('Капитан не может исключить самого себя.');
        }

        DB::transaction(function () use ($team, $captain, $target): void {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::where('id', $team->id)->lockForUpdate()->firstOrFail();

            $this->removeMemberFromLockedTeam($lockedTeam, $target, TeamLeaveReason::KickedByCaptain, $captain);

            $target->notify(new EcoCityNotification(
                'Исключение из команды',
                "Вы были исключены из команды «{$lockedTeam->name}» капитаном.",
                '/teams',
                'teams'
            ));
        });
    }

    public function leaveTeam(Team $team, User $user): void
    {
        DB::transaction(function () use ($team, $user): void {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::where('id', $team->id)->lockForUpdate()->firstOrFail();
            $activeMembers = TeamMember::where('team_id', $lockedTeam->id)->whereNull('left_at')->lockForUpdate()->get();
            $membership = $activeMembers->firstWhere('user_id', $user->id);

            if (! $membership) {
                throw new DomainException('Вы не состоите в этой команде.');
            }

            if ($membership->is_captain && $activeMembers->count() > 1) {
                throw new DomainException(__('ecocity.captain_cannot_leave'));
            }

            if ($membership->is_captain && $activeMembers->count() === 1) {
                $this->disbandLockedTeam($lockedTeam, $membership, TeamLeaveReason::TeamDisbanded, $user);

                return;
            }

            $this->removeMemberFromLockedTeam($lockedTeam, $user, TeamLeaveReason::SelfLeft, $user);
        });
    }

    /**
     * Исключение пользователя при блокировке администратором (раздел 5.5).
     */
    public function removeUserOnBlock(User $user, User $admin): void
    {
        $membership = $user->activeMembership()->first();
        if (! $membership) {
            return;
        }

        /** @var Team $lockedTeam */
        $lockedTeam = Team::where('id', $membership->team_id)->lockForUpdate()->firstOrFail();
        $activeMembers = TeamMember::where('team_id', $lockedTeam->id)->whereNull('left_at')->lockForUpdate()->get();

        if ($membership->is_captain && $activeMembers->count() > 1) {
            throw new DomainException('Нельзя заблокировать капитана команды, пока в ней есть другие участники. Сначала необходимо передать права капитана.');
        }

        if ($membership->is_captain && $activeMembers->count() === 1) {
            $this->disbandLockedTeam($lockedTeam, $membership, TeamLeaveReason::Blocked, $admin);

            return;
        }

        $this->removeMemberFromLockedTeam($lockedTeam, $user, TeamLeaveReason::Blocked, $admin);
    }

    public function transferCaptaincy(Team $team, User $currentCaptain, User $newCaptain, string $currentPassword): void
    {
        if (! Hash::check($currentPassword, $currentCaptain->password)) {
            throw new DomainException('Текущий пароль указан неверно.');
        }

        if ($currentCaptain->id === $newCaptain->id) {
            throw new DomainException('Вы уже являетесь капитаном команды.');
        }

        DB::transaction(function () use ($team, $currentCaptain, $newCaptain): void {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::where('id', $team->id)->lockForUpdate()->firstOrFail();
            $activeMembers = TeamMember::where('team_id', $lockedTeam->id)->whereNull('left_at')->with('user')->lockForUpdate()->get();

            $oldCapMember = $activeMembers->firstWhere('user_id', $currentCaptain->id);
            $newCapMember = $activeMembers->firstWhere('user_id', $newCaptain->id);

            if (! $oldCapMember || ! $oldCapMember->is_captain || ! $newCapMember) {
                throw new DomainException('Передать права капитана можно только действующему участнику своей команды.');
            }

            $oldCapMember->is_captain = false;
            $oldCapMember->save();

            $newCapMember->is_captain = true;
            $newCapMember->save();

            $lockedTeam->captain_id = $newCaptain->id;
            $lockedTeam->save();

            foreach ($activeMembers as $member) {
                if ($member->user) {
                    $member->user->notify(new EcoCityNotification(
                        'Смена капитана команды',
                        "В команде «{$lockedTeam->name}» назначен новый капитан: {$newCaptain->name}.",
                        "/teams/{$lockedTeam->id}",
                        'teams'
                    ));
                }
            }

            $this->audit->log('captaincy_transferred', $currentCaptain, 'Team', $lockedTeam->id, ['captain_id' => $currentCaptain->id], ['captain_id' => $newCaptain->id]);
        });
    }

    public function cancelOtherPendingRequests(User $user, int $exceptTeamId): void
    {
        $others = TeamJoinRequest::with('team')
            ->where('user_id', $user->id)
            ->where('team_id', '!=', $exceptTeamId)
            ->where('status', JoinRequestStatus::Pending->value)
            ->get();

        foreach ($others as $req) {
            $req->status = JoinRequestStatus::Cancelled;
            $req->save();

            $user->notify(new EcoCityNotification(
                'Заявка аннулирована',
                "Ваша заявка в команду «{$req->team->name}» автоматически аннулирована после вступления в другую команду.",
                '/teams',
                'teams'
            ));
        }
    }

    private function syncRegistrationsOnMemberAdded(Team $team, User $newUser, int $newSize): void
    {
        $registrations = EventRegistration::query()
            ->where('team_id', $team->id)
            ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlisted->value])
            ->lockForUpdate()
            ->get();

        foreach ($registrations as $reg) {
            /** @var Event $event */
            $event = Event::where('id', $reg->event_id)->lockForUpdate()->firstOrFail();

            if (in_array($event->status, [EventStatus::Completed, EventStatus::Cancelled], true)) {
                continue;
            }

            if ($reg->status === RegistrationStatus::Confirmed) {
                if ($event->status === EventStatus::RegistrationClosed || ! $event->isRegistrationPeriodActive()) {
                    throw new DomainException(__('ecocity.membership_closed_registration', ['event' => $event->title]));
                }

                $occupied = (int) EventRegistration::query()
                    ->where('event_id', $event->id)
                    ->where('status', RegistrationStatus::Confirmed->value)
                    ->sum('team_size');

                $available = max(0, $event->max_participants - $occupied);
                if ($available < 1) {
                    throw new DomainException(__('ecocity.membership_exceeds_limit', [
                        'event' => $event->title,
                        'available' => $available,
                        'required' => $newSize,
                    ]));
                }

                $reg->team_size = $newSize;
                $reg->save();

                EventRegistrationMember::create([
                    'event_registration_id' => $reg->id,
                    'user_id' => $newUser->id,
                ]);
            } else {
                $reg->team_size = $newSize;
                $reg->save();
            }
        }
    }

    private function removeMemberFromLockedTeam(Team $team, User $user, TeamLeaveReason $reason, User $actor): void
    {
        $activeMembers = TeamMember::where('team_id', $team->id)->whereNull('left_at')->lockForUpdate()->get();
        $membership = $activeMembers->firstWhere('user_id', $user->id);

        if (! $membership) {
            throw new DomainException('Пользователь не состоит в этой команде.');
        }

        $newSize = $activeMembers->count() - 1;
        $minTeamSize = (int) config('ecocity.min_team_size', 2);

        $registrations = EventRegistration::query()
            ->where('team_id', $team->id)
            ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlisted->value])
            ->lockForUpdate()
            ->get();

        foreach ($registrations as $reg) {
            /** @var Event $event */
            $event = Event::where('id', $reg->event_id)->lockForUpdate()->firstOrFail();

            if (in_array($event->status, [EventStatus::Completed, EventStatus::Cancelled], true)) {
                continue;
            }

            if ($reg->status === RegistrationStatus::Confirmed) {
                if ($event->status === EventStatus::RegistrationClosed || ! $event->isRegistrationPeriodActive()) {
                    throw new DomainException(__('ecocity.membership_closed_registration', ['event' => $event->title]));
                }

                if ($newSize < $minTeamSize) {
                    throw new DomainException(__('ecocity.too_few_members', ['min' => $minTeamSize]));
                }

                $reg->team_size = $newSize;
                $reg->save();

                EventRegistrationMember::where('event_registration_id', $reg->id)
                    ->where('user_id', $user->id)
                    ->delete();

                $this->waitlist->processForLockedEvent($event);
            } else {
                $reg->team_size = $newSize;
                $reg->save();
            }
        }

        $membership->left_at = now('UTC');
        $membership->leave_reason = $reason;
        $membership->save();

        $this->audit->log('team_member_removed', $actor, 'Team', $team->id, null, ['user_id' => $user->id, 'reason' => $reason->value]);
    }

    private function disbandLockedTeam(Team $team, TeamMember $soleMember, TeamLeaveReason $reason, User $actor): void
    {
        $registrations = EventRegistration::query()
            ->where('team_id', $team->id)
            ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlisted->value])
            ->lockForUpdate()
            ->get();

        foreach ($registrations as $reg) {
            /** @var Event $event */
            $event = Event::where('id', $reg->event_id)->lockForUpdate()->firstOrFail();

            if ($reg->status === RegistrationStatus::Confirmed && ($event->status === EventStatus::RegistrationClosed || ! $event->isRegistrationPeriodActive())) {
                throw new DomainException(__('ecocity.membership_closed_registration', ['event' => $event->title]));
            }

            $wasConfirmed = $reg->status === RegistrationStatus::Confirmed;
            $reg->status = RegistrationStatus::CancelledByTeam;
            $reg->cancelled_at = now('UTC');
            $reg->save();

            if ($wasConfirmed) {
                EventRegistrationMember::where('event_registration_id', $reg->id)->delete();
                $this->waitlist->processForLockedEvent($event);
            }
        }

        $soleMember->left_at = now('UTC');
        $soleMember->leave_reason = $reason;
        $soleMember->is_captain = false;
        $soleMember->save();

        $team->captain_id = null;
        $team->disbanded_at = now('UTC');
        $team->save();

        TeamJoinRequest::where('team_id', $team->id)
            ->where('status', JoinRequestStatus::Pending->value)
            ->update(['status' => JoinRequestStatus::Cancelled->value]);

        $team->invitations()->whereNull('revoked_at')->update(['revoked_at' => now('UTC')]);

        $this->audit->log('team_disbanded', $actor, 'Team', $team->id, null, ['reason' => $reason->value]);
    }

    private function normalizeTeamName(string $name): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($name)) ?? '');
    }
}
