<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\TeamInvitation;
use App\Services\TeamInvitationService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvitationController extends Controller
{
    public function __construct(
        private readonly TeamInvitationService $invitationService,
    ) {}

    public function store(Request $request, Team $team): RedirectResponse
    {
        Gate::authorize('manage', $team);

        $created = $this->invitationService->create($team, $request->user());
        $url = route('invites.show', $created['token']);

        return redirect()->route('teams.show', $team->id)
            ->with('created_invite_url', $url)
            ->with('success', 'Ссылка-приглашение создана.');
    }

    public function revoke(Request $request, TeamInvitation $invitation): RedirectResponse
    {
        Gate::authorize('manage', $invitation->team);

        $this->invitationService->revoke($invitation, $request->user());

        return redirect()->route('teams.show', $invitation->team_id)
            ->with('success', 'Приглашение отозвано.');
    }

    public function show(Request $request, string $token): View
    {
        $user = $request->user();
        if ($user && $user->isAdmin()) {
            abort(403);
        }

        $invitation = $this->invitationService->findValidByToken($token);
        if (! $invitation) {
            abort(404, __('ecocity.invalid_invitation'));
        }

        if (! $user) {
            redirect()->setIntendedUrl(route('invites.show', $token));
        }

        $team = $invitation->team;
        $membersCount = $team->activeMembers()->count();

        return view('invites.show', [
            'invitation' => $invitation,
            'team' => $team,
            'membersCount' => $membersCount,
            'token' => $token,
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            abort(403);
        }

        try {
            $team = $this->invitationService->accept($token, $user);
        } catch (DomainException $e) {
            if ($e->getMessage() === __('ecocity.invalid_invitation')) {
                abort(404, __('ecocity.invalid_invitation'));
            }

            return redirect()->route('invites.show', $token)->with('error', $e->getMessage());
        }

        return redirect()->route('teams.show', $team->id)
            ->with('success', "Вы вступили в команду «{$team->name}»!");
    }
}
