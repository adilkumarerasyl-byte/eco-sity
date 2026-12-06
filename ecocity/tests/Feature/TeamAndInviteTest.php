<?php

namespace Tests\Feature;

use App\Enums\JoinRequestStatus;
use App\Enums\UserRole;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\TeamJoinRequest;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TeamAndInviteTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_and_exhausted_invitations_return_404_and_valid_invite_redirects_after_register(): void
    {
        $captain = new User([
            'name' => 'Капитан',
            'email' => 'cap@ecocity.wsk',
            'phone' => '+77010000001',
            'password' => Hash::make('userpass1'),
        ]);
        $captain->role = UserRole::User;
        $captain->save();

        $team = Team::create(['name' => 'Чистый берег', 'captain_id' => $captain->id]);
        TeamMember::create(['team_id' => $team->id, 'user_id' => $captain->id, 'is_captain' => true, 'joined_at' => now()]);

        TeamInvitation::create([
            'team_id' => $team->id,
            'created_by' => $captain->id,
            'token_hash' => hash('sha256', 'EXPIREDTOKEN0000000000000000000000000001'),
            'expires_at' => now()->subHour(),
            'max_uses' => 5,
            'uses_count' => 0,
        ]);

        TeamInvitation::create([
            'team_id' => $team->id,
            'created_by' => $captain->id,
            'token_hash' => hash('sha256', 'EXHAUSTEDTOKEN00000000000000000000000001'),
            'expires_at' => now()->addHour(),
            'max_uses' => 1,
            'uses_count' => 1,
        ]);

        $validToken = 'VALIDTOKEN000000000000000000000000000001';
        TeamInvitation::create([
            'team_id' => $team->id,
            'created_by' => $captain->id,
            'token_hash' => hash('sha256', $validToken),
            'expires_at' => now()->addHour(),
            'max_uses' => 5,
            'uses_count' => 0,
        ]);

        $this->get('/invite/EXPIREDTOKEN0000000000000000000000000001')->assertStatus(404);
        $this->get('/invite/EXHAUSTEDTOKEN00000000000000000000000001')->assertStatus(404);

        $this->get("/invite/{$validToken}")->assertStatus(200);

        $regResponse = $this->post('/register', [
            'name' => 'Новый Участник',
            'email' => 'newmember@example.com',
            'phone' => '+77019991122',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ]);
        $regResponse->assertRedirect(route('invites.show', $validToken));

        $this->post("/invite/{$validToken}/accept")->assertRedirect(route('teams.show', $team->id));
        $this->assertDatabaseHas('team_members', [
            'team_id' => $team->id,
            'left_at' => null,
        ]);
    }

    public function test_joining_team_cancels_other_pending_requests(): void
    {
        $cap1 = new User(['name' => 'Cap1', 'email' => 'c1@wsk.kz', 'phone' => '+77010000101', 'password' => Hash::make('pass1234')]);
        $cap1->role = UserRole::User;
        $cap1->save();
        $cap2 = new User(['name' => 'Cap2', 'email' => 'c2@wsk.kz', 'phone' => '+77010000102', 'password' => Hash::make('pass1234')]);
        $cap2->role = UserRole::User;
        $cap2->save();
        $applicant = new User(['name' => 'App', 'email' => 'app@wsk.kz', 'phone' => '+77010000103', 'password' => Hash::make('pass1234')]);
        $applicant->role = UserRole::User;
        $applicant->save();

        $t1 = Team::create(['name' => 'Команда 1', 'captain_id' => $cap1->id]);
        TeamMember::create(['team_id' => $t1->id, 'user_id' => $cap1->id, 'is_captain' => true, 'joined_at' => now()]);
        $t2 = Team::create(['name' => 'Команда 2', 'captain_id' => $cap2->id]);
        TeamMember::create(['team_id' => $t2->id, 'user_id' => $cap2->id, 'is_captain' => true, 'joined_at' => now()]);

        $r1 = new TeamJoinRequest(['team_id' => $t1->id, 'user_id' => $applicant->id]);
        $r1->status = JoinRequestStatus::Pending;
        $r1->save();

        $r2 = new TeamJoinRequest(['team_id' => $t2->id, 'user_id' => $applicant->id]);
        $r2->status = JoinRequestStatus::Pending;
        $r2->save();

        $this->actingAs($cap1)->post("/join-requests/{$r1->id}/approve")->assertRedirect("/teams/{$t1->id}");

        $this->assertDatabaseHas('team_join_requests', ['id' => $r1->id, 'status' => JoinRequestStatus::Approved->value]);
        $this->assertDatabaseHas('team_join_requests', ['id' => $r2->id, 'status' => JoinRequestStatus::Cancelled->value]);
    }
}
