<?php

namespace App\Services;

use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class UserManagementService
{
    public function __construct(
        private readonly TeamMembershipService $membershipService,
        private readonly AuditService $audit,
    ) {}

    public function blockUser(User $target, User $admin, string $reason): void
    {
        if ($target->isAdmin() || $target->id === $admin->id) {
            throw new DomainException('Нельзя заблокировать администратора.');
        }

        if ($target->is_blocked) {
            throw new DomainException('Пользователь уже заблокирован.');
        }

        DB::transaction(function () use ($target, $admin, $reason): void {
            /** @var User $locked */
            $locked = User::where('id', $target->id)->lockForUpdate()->firstOrFail();

            $this->membershipService->removeUserOnBlock($locked, $admin);

            $locked->is_blocked = true;
            $locked->blocked_reason = trim($reason);
            $locked->blocked_at = now('UTC');
            $locked->save();

            $this->audit->log(
                'user_blocked',
                $admin,
                'User',
                $locked->id,
                ['is_blocked' => false],
                ['is_blocked' => true, 'blocked_reason' => $locked->blocked_reason]
            );
        });
    }

    public function unblockUser(User $target, User $admin): void
    {
        if (! $target->is_blocked) {
            throw new DomainException('Пользователь не заблокирован.');
        }

        $target->is_blocked = false;
        $target->blocked_reason = null;
        $target->blocked_at = null;
        $target->save();

        $this->audit->log(
            'user_unblocked',
            $admin,
            'User',
            $target->id,
            ['is_blocked' => true],
            ['is_blocked' => false]
        );
    }
}
