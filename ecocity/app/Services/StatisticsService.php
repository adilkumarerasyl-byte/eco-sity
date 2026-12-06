<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\EventRegistrationMember;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class StatisticsService
{
    private const CACHE_KEY = 'ecocity.public_stats';

    /**
     * Получить статистику для блока «EcoCity в цифрах».
     *
     * @return array{users_count: int, teams_count: int, completed_events_count: int, attended_volunteers_count: int}
     */
    public function getPublicStats(): array
    {
        $minutes = (int) config('ecocity.stats_cache_minutes', 10);

        return Cache::remember(self::CACHE_KEY, now()->addMinutes($minutes), function (): array {
            $usersCount = User::query()
                ->where('role', UserRole::User->value)
                ->where('is_blocked', false)
                ->count();

            $teamsCount = Team::query()
                ->whereNull('disbanded_at')
                ->count();

            $completedEventsCount = Event::query()
                ->where('status', EventStatus::Completed->value)
                ->count();

            $attendedVolunteersCount = EventRegistrationMember::query()
                ->where('attended', true)
                ->whereHas('registration.event', function ($q): void {
                    $q->where('status', EventStatus::Completed->value);
                })
                ->count();

            return [
                'users_count' => $usersCount,
                'teams_count' => $teamsCount,
                'completed_events_count' => $completedEventsCount,
                'attended_volunteers_count' => $attendedVolunteersCount,
            ];
        });
    }

    public function invalidate(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
