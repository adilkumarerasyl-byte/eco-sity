<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Mail\EventCancelledMail;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventStatusHistory;
use App\Models\User;
use App\Notifications\EcoCityNotification;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class EventStatusService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly StatisticsService $stats,
    ) {}

    public function changeStatus(Event $event, EventStatus $targetStatus, ?User $actor, ?string $comment = null): void
    {
        DB::transaction(function () use ($event, $targetStatus, $actor, $comment): void {
            /** @var Event $locked */
            $locked = Event::where('id', $event->id)->lockForUpdate()->firstOrFail();
            $fromStatus = $locked->status;

            if (! $fromStatus->canTransitionTo($targetStatus)) {
                throw new DomainException(__('ecocity.invalid_status_transition', [
                    'from' => $fromStatus->label(),
                    'to' => $targetStatus->label(),
                ]));
            }

            $now = now('UTC');

            if ($fromStatus === EventStatus::Draft && $targetStatus === EventStatus::RegistrationOpen) {
                if ($locked->registration_ends_at->lessThanOrEqualTo($now)) {
                    throw new DomainException('Для открытия регистрации дата окончания регистрации должна быть в будущем.');
                }
            }

            if ($fromStatus === EventStatus::RegistrationOpen && $targetStatus === EventStatus::Draft) {
                if ($locked->registrations()->exists()) {
                    throw new DomainException('Нельзя вернуть в черновик мероприятие, у которого уже есть регистрации.');
                }
            }

            if ($fromStatus === EventStatus::RegistrationClosed && $targetStatus === EventStatus::RegistrationOpen) {
                if ($locked->starts_at->lessThanOrEqualTo($now) || $locked->registration_ends_at->lessThanOrEqualTo($now)) {
                    throw new DomainException('Для повторного открытия регистрации мероприятие не должно начаться, а окончание регистрации должно быть продлено.');
                }
            }

            if ($targetStatus === EventStatus::Completed) {
                if ($locked->ends_at->isFuture()) {
                    throw new DomainException('Перевести мероприятие в статус «Завершено» можно только после его фактического окончания.');
                }
            }

            $cleanComment = $comment !== null ? trim($comment) : null;
            if ($targetStatus === EventStatus::Cancelled) {
                if (! $cleanComment || mb_strlen($cleanComment) < 10) {
                    throw new DomainException('Для отмены мероприятия необходимо указать причину (не менее 10 символов).');
                }
                $locked->cancellation_reason = $cleanComment;
            }

            $locked->status = $targetStatus;
            $locked->version = $locked->version + 1;
            $locked->save();

            EventStatusHistory::create([
                'event_id' => $locked->id,
                'from_status' => $fromStatus,
                'to_status' => $targetStatus,
                'changed_by' => $actor?->id,
                'comment' => $cleanComment,
                'created_at' => $now,
            ]);

            if ($targetStatus === EventStatus::RegistrationClosed) {
                $this->expireWaitlist($locked, $now);
            }

            if ($targetStatus === EventStatus::Cancelled) {
                $this->cancelAllRegistrations($locked, $cleanComment ?? '', $now);
            }

            $this->audit->log(
                'event_status_changed',
                $actor,
                'Event',
                $locked->id,
                ['status' => $fromStatus->value],
                ['status' => $targetStatus->value, 'comment' => $cleanComment],
                $actor?->email ?? 'Система'
            );
        });

        $this->stats->invalidate();
    }

    private function expireWaitlist(Event $event, Carbon $now): void
    {
        $waitlisted = EventRegistration::with('team.captain')
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Waitlisted->value)
            ->lockForUpdate()
            ->get();

        foreach ($waitlisted as $reg) {
            $reg->status = RegistrationStatus::WaitlistExpired;
            $reg->cancelled_at = $now;
            $reg->save();

            if ($reg->team && $reg->team->captain) {
                $reg->team->captain->notify(new EcoCityNotification(
                    'Лист ожидания истёк',
                    "Регистрация на мероприятие «{$event->title}» закрыта. Ваша команда «{$reg->team->name}» не попала в основной состав.",
                    "/events/{$event->id}",
                    'waitlist'
                ));
            }
        }
    }

    private function cancelAllRegistrations(Event $event, string $reason, Carbon $now): void
    {
        $activeRegs = EventRegistration::with('team.activeMembers.user')
            ->where('event_id', $event->id)
            ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlisted->value])
            ->lockForUpdate()
            ->get();

        $notifiedUserIds = [];
        $emailsToQueue = [];

        foreach ($activeRegs as $reg) {
            $reg->status = RegistrationStatus::CancelledByEvent;
            $reg->cancelled_at = $now;
            $reg->save();

            if ($reg->team) {
                foreach ($reg->team->activeMembers as $member) {
                    if ($member->user && ! in_array($member->user->id, $notifiedUserIds, true)) {
                        $notifiedUserIds[] = $member->user->id;
                        $member->user->notify(new EcoCityNotification(
                            'Мероприятие отменено',
                            "Мероприятие «{$event->title}» отменено. Причина: {$reason}",
                            "/events/{$event->id}",
                            'events'
                        ));
                        $emailsToQueue[] = $member->user->email;
                    }
                }
            }
        }

        if (! empty($emailsToQueue)) {
            DB::afterCommit(function () use ($emailsToQueue, $event, $reason): void {
                foreach ($emailsToQueue as $email) {
                    Mail::to($email)->queue(new EventCancelledMail($event, $reason));
                }
            });
        }
    }
}
