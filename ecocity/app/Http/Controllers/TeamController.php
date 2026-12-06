<?php

namespace App\Http\Controllers;

use App\Enums\JoinRequestStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\TeamRequest;
use App\Http\Requests\TransferCaptaincyRequest;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\User;
use App\Services\TeamMembershipService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function __construct(
        private readonly TeamMembershipService $membershipService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $hasFreeSlots = $request->boolean('has_free_slots');
        $showDisbanded = $user->isAdmin() && $request->boolean('show_disbanded');
        $sort = $request->query('sort', 'name');
        $dir = $request->query('dir', 'asc') === 'desc' ? 'desc' : 'asc';
        $maxTeamSize = (int) config('ecocity.max_team_size', 10);

        $query = Team::query()
            ->with(['captain'])
            ->withCount([
                'activeMembers',
                'registrations as confirmed_events_count' => fn ($q) => $q->where('status', RegistrationStatus::Confirmed->value),
            ]);

        if (! $showDisbanded) {
            $query->whereNull('disbanded_at');
        }

        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($hasFreeSlots) {
            $query->whereNull('disbanded_at')
                ->has('activeMembers', '<', $maxTeamSize);
        }

        if ($sort === 'members') {
            $query->orderBy('active_members_count', $dir)->orderBy('name');
        } else {
            $query->orderBy('name', $dir);
        }

        $teams = $query->paginate(12)->withQueryString();

        return view('teams.index', [
            'teams' => $teams,
            'search' => $search,
            'hasFreeSlots' => $hasFreeSlots,
            'showDisbanded' => $showDisbanded,
            'sort' => $sort,
            'dir' => $dir,
            'maxTeamSize' => $maxTeamSize,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Team::class);

        return view('teams.create');
    }

    public function store(TeamRequest $request): RedirectResponse
    {
        Gate::authorize('create', Team::class);

        try {
            $team = $this->membershipService->createTeam(
                $request->user(),
                $request->validated('name'),
                $request->validated('description')
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['name' => $e->getMessage()]);
        }

        return redirect()->route('teams.show', $team->id)
            ->with('success', "Команда «{$team->name}» успешно создана.");
    }

    public function show(Request $request, Team $team): View
    {
        Gate::authorize('view', $team);

        $user = $request->user();
        $isCaptain = ! $team->isDisbanded() && $team->captain_id === $user->id;
        $isAdmin = $user->isAdmin();

        $team->load([
            'captain',
            'activeMembers.user',
            'registrations' => function ($q) use ($isAdmin): void {
                if (! $isAdmin) {
                    $q->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlisted->value]);
                }
                $q->with('event.direction')->orderByDesc('created_at');
            },
        ]);

        $userMembership = $user->activeMembership;
        $pendingJoinRequest = null;
        if (! $isAdmin && ! $userMembership) {
            $pendingJoinRequest = TeamJoinRequest::where('team_id', $team->id)
                ->where('user_id', $user->id)
                ->where('status', JoinRequestStatus::Pending->value)
                ->first();
        }

        $pendingRequests = $isCaptain
            ? $team->joinRequests()->with('user')->where('status', JoinRequestStatus::Pending->value)->orderBy('created_at')->get()
            : collect();

        $invitations = $isCaptain
            ? $team->invitations()->orderByDesc('created_at')->get()
            : collect();

        $membershipHistory = $isAdmin
            ? $team->members()->with('user')->orderByDesc('joined_at')->get()
            : collect();

        return view('teams.show', [
            'team' => $team,
            'isCaptain' => $isCaptain,
            'isAdmin' => $isAdmin,
            'userMembership' => $userMembership,
            'pendingJoinRequest' => $pendingJoinRequest,
            'pendingRequests' => $pendingRequests,
            'invitations' => $invitations,
            'membershipHistory' => $membershipHistory,
            'maxTeamSize' => (int) config('ecocity.max_team_size', 10),
        ]);
    }

    public function edit(Request $request, Team $team): View
    {
        Gate::authorize('update', $team);

        return view('teams.edit', ['team' => $team]);
    }

    public function update(TeamRequest $request, Team $team): RedirectResponse
    {
        Gate::authorize('update', $team);

        try {
            $this->membershipService->updateTeam(
                $team,
                $request->user(),
                $request->validated('name'),
                $request->validated('description')
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['name' => $e->getMessage()]);
        }

        return redirect()->route('teams.show', $team->id)
            ->with('success', 'Информация о команде обновлена.');
    }

    public function leave(Request $request, Team $team): RedirectResponse
    {
        Gate::authorize('leave', $team);

        try {
            $this->membershipService->leaveTeam($team, $request->user());
        } catch (DomainException $e) {
            return redirect()->route('teams.show', $team->id)->with('error', $e->getMessage());
        }

        return redirect()->route('teams.index')
            ->with('success', 'Вы вышли из команды.');
    }

    public function kick(Request $request, Team $team, User $member): RedirectResponse
    {
        Gate::authorize('manage', $team);

        try {
            $this->membershipService->kickMember($team, $request->user(), $member);
        } catch (DomainException $e) {
            return redirect()->route('teams.show', $team->id)->with('error', $e->getMessage());
        }

        return redirect()->route('teams.show', $team->id)
            ->with('success', "Участник {$member->name} исключён из команды.");
    }

    public function transferCaptaincy(TransferCaptaincyRequest $request, Team $team): RedirectResponse
    {
        Gate::authorize('manage', $team);

        $newCaptain = User::findOrFail($request->validated('new_captain_id'));

        try {
            $this->membershipService->transferCaptaincy(
                $team,
                $request->user(),
                $newCaptain,
                $request->validated('current_password')
            );
        } catch (DomainException $e) {
            return redirect()->route('teams.show', $team->id)->with('error', $e->getMessage());
        }

        return redirect()->route('teams.show', $team->id)
            ->with('success', "Права капитана переданы пользователю {$newCaptain->name}.");
    }
}
