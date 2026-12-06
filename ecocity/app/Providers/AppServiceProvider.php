<?php

namespace App\Providers;

use App\Enums\VolunteerApplicationStatus;
use App\Models\VolunteerApplication;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('components.pagination');

        View::composer('layouts.app', function ($view): void {
            $user = Auth::user();
            if (! $user) {
                return;
            }

            $unreadCount = $user->unreadNotifications()->count();
            $teamId = $user->isAdmin()
                ? null
                : $user->activeMembership()->value('team_id');
            $pendingAppsCount = $user->isAdmin()
                ? VolunteerApplication::where('status', VolunteerApplicationStatus::Pending->value)->count()
                : 0;

            $view->with([
                'headerUnreadNotificationsCount' => $unreadCount,
                'headerUserTeamId' => $teamId,
                'headerPendingApplicationsCount' => $pendingAppsCount,
            ]);
        });
    }
}
