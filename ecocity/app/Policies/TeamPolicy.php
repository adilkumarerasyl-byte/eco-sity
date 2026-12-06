<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

class TeamPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() || $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return ! $user->isAdmin() && ! $user->activeMembership()->exists();
    }

    public function update(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() && $team->captain_id === $user->id;
    }

    public function manage(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() && $team->captain_id === $user->id;
    }

    public function apply(User $user, Team $team): bool
    {
        return ! $user->isAdmin() && ! $team->isDisbanded() && ! $user->activeMembership()->exists();
    }

    public function leave(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() && $team->activeMembers()->where('user_id', $user->id)->exists();
    }
}
