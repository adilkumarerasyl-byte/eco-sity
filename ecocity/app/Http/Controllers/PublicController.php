<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Direction;
use App\Models\Event;
use App\Services\StatisticsService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function __construct(
        private readonly StatisticsService $statsService,
    ) {}

    public function home(): View
    {
        $user = Auth::user();
        $userTeam = null;
        $nearestTeamEvent = null;

        if ($user && ! $user->isAdmin()) {
            $userTeam = $user->activeMembership()->with('team')->first()?->team;
            if ($userTeam) {
                $nearestTeamEvent = Event::query()
                    ->whereHas('registrations', function ($q) use ($userTeam): void {
                        $q->where('team_id', $userTeam->id)
                            ->where('status', RegistrationStatus::Confirmed->value);
                    })
                    ->whereIn('status', [EventStatus::RegistrationOpen->value, EventStatus::RegistrationClosed->value])
                    ->where('starts_at', '>', now('UTC'))
                    ->orderBy('starts_at')
                    ->first();
            }
        }

        // Ровно 3 карточки предстоящих мероприятий (сначала RegistrationOpen, затем RegistrationClosed в будущем)
        $openEvents = Event::query()
            ->with('direction')
            ->withSum([
                'registrations as occupied_seats' => fn ($q) => $q->where('status', RegistrationStatus::Confirmed->value),
            ], 'team_size')
            ->where('status', EventStatus::RegistrationOpen->value)
            ->orderBy('starts_at')
            ->limit(3)
            ->get();

        $upcomingEvents = $openEvents;
        if ($upcomingEvents->count() < 3) {
            $needed = 3 - $upcomingEvents->count();
            $closedFuture = Event::query()
                ->with('direction')
                ->withSum([
                    'registrations as occupied_seats' => fn ($q) => $q->where('status', RegistrationStatus::Confirmed->value),
                ], 'team_size')
                ->where('status', EventStatus::RegistrationClosed->value)
                ->where('starts_at', '>', now('UTC'))
                ->orderBy('starts_at')
                ->limit($needed)
                ->get();

            $upcomingEvents = $upcomingEvents->concat($closedFuture);
        }

        return view('home', [
            'userTeam' => $userTeam,
            'nearestTeamEvent' => $nearestTeamEvent,
            'upcomingEvents' => $upcomingEvents,
            'stats' => $this->statsService->getPublicStats(),
        ]);
    }

    public function about(): View
    {
        $directions = Direction::query()
            ->withCount([
                'events as published_events_count' => fn ($q) => $q->where('status', '!=', EventStatus::Draft->value),
            ])
            ->orderBy('id')
            ->get();

        return view('about', [
            'directions' => $directions,
            'stats' => $this->statsService->getPublicStats(),
        ]);
    }

    public function sitemap(): Response
    {
        $events = Event::query()
            ->where('status', '!=', EventStatus::Draft->value)
            ->orderBy('id')
            ->get(['id', 'updated_at']);

        $xml = view('seo.sitemap', [
            'events' => $events,
        ])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /profile',
            'Disallow: /teams',
            'Disallow: /notifications',
            'Disallow: /users',
            'Disallow: /applications',
            'Disallow: /reports',
            'Disallow: /audit',
            'Disallow: /events/new',
            'Disallow: /events/*/edit',
            'Sitemap: '.url('/sitemap.xml'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
