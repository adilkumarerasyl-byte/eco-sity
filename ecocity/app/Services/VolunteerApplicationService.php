<?php

namespace App\Services;

use App\Enums\JoinRequestStatus;
use App\Enums\ParticipationFormat;
use App\Enums\UserRole;
use App\Enums\VolunteerApplicationStatus;
use App\Mail\VolunteerApprovedMail;
use App\Mail\VolunteerRejectedMail;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Notifications\EcoCityNotification;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class VolunteerApplicationService
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    /**
     * Подать предварительную заявку волонтёра.
     *
     * @param  array<string, mixed>  $data
     */
    public function submit(array $data): VolunteerApplication
    {
        $email = mb_strtolower(trim((string) $data['email']));

        if (User::where('email', $email)->exists()) {
            throw new DomainException('Пользователь с таким адресом электронной почты уже зарегистрирован.');
        }

        if (VolunteerApplication::where('email', $email)->where('status', VolunteerApplicationStatus::Pending->value)->exists()) {
            throw new DomainException('Заявка с этим адресом электронной почты уже находится на рассмотрении.');
        }

        $format = ParticipationFormat::from((string) $data['participation_format']);
        $teamName = $format === ParticipationFormat::Team ? trim((string) ($data['team_name'] ?? '')) : null;

        return DB::transaction(function () use ($data, $email, $format, $teamName): VolunteerApplication {
            $app = new VolunteerApplication([
                'full_name' => trim((string) $data['full_name']),
                'email' => $email,
                'phone' => $data['phone'],
                'participation_format' => $format,
                'team_name' => $teamName !== '' ? $teamName : null,
                'direction_id' => (int) $data['direction_id'],
                'preferred_times' => array_values($data['preferred_times']),
                'comment' => isset($data['comment']) && trim((string) $data['comment']) !== '' ? trim((string) $data['comment']) : null,
            ]);
            $app->status = VolunteerApplicationStatus::Pending;
            $app->save();

            $admins = User::where('role', UserRole::Admin->value)->get();
            foreach ($admins as $admin) {
                $admin->notify(new EcoCityNotification(
                    'Новая заявка волонтёра',
                    "Поступила новая заявка волонтёра от {$app->full_name} ({$app->email}).",
                    '/applications',
                    'applications'
                ));
            }

            return $app;
        });
    }

    /**
     * Одобрить заявку волонтёра в одной транзакции.
     *
     * @return array{user: User, warning: string|null}
     */
    public function approve(VolunteerApplication $application, User $admin): array
    {
        return DB::transaction(function () use ($application, $admin): array {
            /** @var VolunteerApplication $locked */
            $locked = VolunteerApplication::where('id', $application->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== VolunteerApplicationStatus::Pending) {
                throw new DomainException(__('ecocity.application_already_reviewed', ['id' => $locked->id]));
            }

            if (User::where('email', $locked->email)->exists()) {
                throw new DomainException(__('ecocity.email_taken'));
            }

            if (User::where('phone', $locked->phone)->exists()) {
                throw new DomainException('Пользователь с таким номером телефона уже зарегистрирован.');
            }

            $tempPassword = Str::random(10).'7a';

            $user = new User([
                'name' => $locked->full_name,
                'email' => $locked->email,
                'phone' => $locked->phone,
                'password' => $tempPassword,
                'must_change_password' => true,
            ]);
            $user->role = UserRole::User;
            $user->save();

            $locked->status = VolunteerApplicationStatus::Approved;
            $locked->reviewed_by = $admin->id;
            $locked->reviewed_at = now('UTC');
            $locked->created_user_id = $user->id;
            $locked->save();

            $warning = null;
            if ($locked->participation_format === ParticipationFormat::Team && $locked->team_name) {
                $normalizedTarget = mb_strtolower(preg_replace('/\s+/u', ' ', trim($locked->team_name)) ?? '');
                $team = Team::query()
                    ->whereNull('disbanded_at')
                    ->whereRaw("LOWER(REGEXP_REPLACE(TRIM(name), '[[:space:]]+', ' ')) = ?", [$normalizedTarget])
                    ->first();

                if ($team) {
                    $joinReq = new TeamJoinRequest([
                        'team_id' => $team->id,
                        'user_id' => $user->id,
                        'comment' => 'Автоматическая заявка из анкеты волонтёра',
                    ]);
                    $joinReq->status = JoinRequestStatus::Pending;
                    $joinReq->save();

                    if ($team->captain) {
                        $team->captain->notify(new EcoCityNotification(
                            'Новая заявка на вступление',
                            "Пользователь {$user->name} подал заявку на вступление в команду «{$team->name}».",
                            "/teams/{$team->id}",
                            'teams'
                        ));
                    }
                } else {
                    $warning = "Команда «{$locked->team_name}» не найдена среди активных команд; заявка на вступление не создана.";
                }
            }

            DB::afterCommit(function () use ($user, $tempPassword): void {
                Mail::to($user->email)->send(new VolunteerApprovedMail($user, $tempPassword));
            });

            $this->audit->log(
                'volunteer_application_approved',
                $admin,
                'VolunteerApplication',
                $locked->id,
                ['status' => VolunteerApplicationStatus::Pending->value],
                ['status' => VolunteerApplicationStatus::Approved->value, 'created_user_id' => $user->id]
            );

            return ['user' => $user, 'warning' => $warning];
        });
    }

    public function reject(VolunteerApplication $application, User $admin, string $reason): void
    {
        DB::transaction(function () use ($application, $admin, $reason): void {
            /** @var VolunteerApplication $locked */
            $locked = VolunteerApplication::where('id', $application->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== VolunteerApplicationStatus::Pending) {
                throw new DomainException(__('ecocity.application_already_reviewed', ['id' => $locked->id]));
            }

            $locked->status = VolunteerApplicationStatus::Rejected;
            $locked->rejection_reason = trim($reason);
            $locked->reviewed_by = $admin->id;
            $locked->reviewed_at = now('UTC');
            $locked->save();

            DB::afterCommit(function () use ($locked, $reason): void {
                Mail::to($locked->email)->send(new VolunteerRejectedMail($locked, $reason));
            });

            $this->audit->log(
                'volunteer_application_rejected',
                $admin,
                'VolunteerApplication',
                $locked->id,
                ['status' => VolunteerApplicationStatus::Pending->value],
                ['status' => VolunteerApplicationStatus::Rejected->value, 'reason' => trim($reason)]
            );
        });
    }
}
