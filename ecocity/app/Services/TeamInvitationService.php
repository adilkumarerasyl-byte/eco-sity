<?php

namespace App\Services;

use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TeamInvitationService
{
    public function __construct(
        private readonly TeamMembershipService $membershipService,
        private readonly AuditService $audit,
    ) {}

    /**
     * Создать приглашение и вернуть открытый токен (только один раз).
     *
     * @return array{invitation: TeamInvitation, token: string}
     */
    public function create(Team $team, User $captain): array
    {
        $token = Str::random(40);
        $ttlHours = (int) config('ecocity.invite_ttl_hours', 72);
        $maxUses = (int) config('ecocity.invite_max_uses', 5);

        $invitation = TeamInvitation::create([
            'team_id' => $team->id,
            'created_by' => $captain->id,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now('UTC')->addHours($ttlHours),
            'max_uses' => $maxUses,
            'uses_count' => 0,
        ]);

        $this->audit->log('invitation_created', $captain, 'TeamInvitation', $invitation->id, null, ['team_id' => $team->id]);

        return ['invitation' => $invitation, 'token' => $token];
    }

    public function revoke(TeamInvitation $invitation, User $captain): void
    {
        if ($invitation->revoked_at === null) {
            $invitation->revoked_at = now('UTC');
            $invitation->save();
            $this->audit->log('invitation_revoked', $captain, 'TeamInvitation', $invitation->id);
        }
    }

    public function findValidByToken(string $token): ?TeamInvitation
    {
        $hash = hash('sha256', $token);
        $invitation = TeamInvitation::with(['team.captain'])
            ->where('token_hash', $hash)
            ->first();

        if (! $invitation || ! $invitation->isValid()) {
            return null;
        }

        return $invitation;
    }

    public function accept(string $token, User $user): Team
    {
        $hash = hash('sha256', $token);

        return DB::transaction(function () use ($hash, $user): Team {
            /** @var TeamInvitation|null $invitation */
            $invitation = TeamInvitation::where('token_hash', $hash)->lockForUpdate()->first();

            if (! $invitation || ! $invitation->isValid()) {
                throw new DomainException(__('ecocity.invalid_invitation'));
            }

            /** @var Team $team */
            $team = Team::where('id', $invitation->team_id)->lockForUpdate()->firstOrFail();

            $this->membershipService->addMemberToLockedTeam($team, $user);

            $invitation->uses_count = $invitation->uses_count + 1;
            $invitation->save();

            $this->membershipService->cancelOtherPendingRequests($user, $team->id);

            $this->audit->log('invitation_accepted', $user, 'TeamInvitation', $invitation->id, null, ['team_id' => $team->id]);

            return $team;
        });
    }
}
