<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationMember;
use App\Models\Team;
use App\Notifications\EcoCityNotification;

class WaitlistService
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    /**
     * Обработать лист ожидания для заблокированного (FOR UPDATE) мероприятия.
     */
    public function processForLockedEvent(Event $event): void
    {
        if (! $event->isRegistrationPeriodActive()) {
            return;
        }

        $occupied = (int) EventRegistration::query()
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Confirmed->value)
            ->sum('team_size');

        $freeSeats = max(0, $event->max_participants - $occupied);
        if ($freeSeats <= 0) {
            return;
        }

        $minTeamSize = (int) config('ecocity.min_team_size', 2);

        $waitlist = EventRegistration::query()
            ->with(['team.activeMembers.user'])
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Waitlisted->value)
            ->orderBy('waitlisted_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($waitlist as $registration) {
            $team = $registration->team;
            if (! $team || $team->isDisbanded()) {
                continue;
            }

            $activeMembers = $team->activeMembers;
            $memberCount = $activeMembers->count();

            if ($memberCount < $minTeamSize || $memberCount > $freeSeats) {
                continue;
            }

            if ($this->hasScheduleOverlap($team, $event)) {
                continue;
            }

            $registration->status = RegistrationStatus::Confirmed;
            $registration->team_size = $memberCount;
            $registration->confirmed_at = now('UTC');
            $registration->save();

            foreach ($activeMembers as $member) {
                EventRegistrationMember::create([
                    'event_registration_id' => $registration->id,
                    'user_id' => $member->user_id,
                ]);

                if ($member->user) {
                    $member->user->notify(new EcoCityNotification(
                        'Регистрация команды подтверждена',
                        "Команда «{$team->name}» переведена из листа ожидания и подтверждена на мероприятие «{$event->title}».",
                        "/events/{$event->id}",
                        'registrations'
                    ));
                }
            }

            $this->audit->log(
                'waitlist_promoted',
                null,
                'EventRegistration',
                $registration->id,
                ['status' => RegistrationStatus::Waitlisted->value],
                ['status' => RegistrationStatus::Confirmed->value, 'team_size' => $memberCount],
                'Система'
            );

            $freeSeats -= $memberCount;
            if ($freeSeats <= 0) {
                break;
            }
        }
    }

    public function hasScheduleOverlap(Team $team, Event $targetEvent): bool
    {
        return EventRegistration::query()
            ->where('team_id', $team->id)
            ->where('event_id', '!=', $targetEvent->id)
            ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlisted->value])
            ->whereHas('event', function ($q) use ($targetEvent): void {
                $q->whereIn('status', [EventStatus::RegistrationOpen->value, EventStatus::RegistrationClosed->value])
                    ->where('starts_at', '<', $targetEvent->ends_at)
                    ->where('ends_at', '>', $targetEvent->starts_at);
            })
            ->exists();
    }
}
