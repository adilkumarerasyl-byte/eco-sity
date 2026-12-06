<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Services\TeamMembershipService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TeamJoinRequestController extends Controller
{
    public function __construct(
        private readonly TeamMembershipService $membershipService,
    ) {}

    public function store(Request $request, Team $team): RedirectResponse
    {
        Gate::authorize('apply', $team);

        try {
            $this->membershipService->submitJoinRequest($team, $request->user(), $request->input('comment'));
        } catch (DomainException $e) {
            return redirect()->route('teams.show', $team->id)->with('error', $e->getMessage());
        }

        return redirect()->route('teams.show', $team->id)
            ->with('success', 'Заявка на вступление отправлена капитану команды.');
    }

    public function withdraw(Request $request, TeamJoinRequest $joinRequest): RedirectResponse
    {
        try {
            $this->membershipService->withdrawJoinRequest($joinRequest, $request->user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('teams.show', $joinRequest->team_id)
            ->with('success', 'Заявка на вступление отозвана.');
    }

    public function approve(Request $request, TeamJoinRequest $joinRequest): RedirectResponse
    {
        Gate::authorize('manage', $joinRequest->team);

        try {
            $this->membershipService->approveJoinRequest($joinRequest, $request->user());
        } catch (DomainException $e) {
            return redirect()->route('teams.show', $joinRequest->team_id)->with('error', $e->getMessage());
        }

        return redirect()->route('teams.show', $joinRequest->team_id)
            ->with('success', 'Заявка одобрена, участник добавлен в команду.');
    }

    public function reject(Request $request, TeamJoinRequest $joinRequest): RedirectResponse
    {
        Gate::authorize('manage', $joinRequest->team);

        try {
            $this->membershipService->rejectJoinRequest($joinRequest, $request->user(), $request->input('comment'));
        } catch (DomainException $e) {
            return redirect()->route('teams.show', $joinRequest->team_id)->with('error', $e->getMessage());
        }

        return redirect()->route('teams.show', $joinRequest->team_id)
            ->with('success', 'Заявка отклонена.');
    }
}
