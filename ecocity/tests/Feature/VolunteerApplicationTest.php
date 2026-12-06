<?php

namespace Tests\Feature;

use App\Enums\JoinRequestStatus;
use App\Enums\ParticipationFormat;
use App\Enums\UserRole;
use App\Enums\VolunteerApplicationStatus;
use App\Mail\VolunteerApprovedMail;
use App\Models\Direction;
use App\Models\Team;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class VolunteerApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_approving_volunteer_application_creates_user_sends_mail_and_creates_join_request(): void
    {
        Mail::fake();

        $admin = new User([
            'name' => 'Админ',
            'email' => 'admin@ecocity.wsk',
            'phone' => '+77010000098',
            'password' => Hash::make('adminpass'),
        ]);
        $admin->role = UserRole::Admin;
        $admin->save();

        $captain = new User([
            'name' => 'Капитан',
            'email' => 'cap@ecocity.wsk',
            'phone' => '+77010000001',
            'password' => Hash::make('userpass1'),
        ]);
        $captain->role = UserRole::User;
        $captain->save();

        $team = Team::create([
            'name' => 'Листопад',
            'description' => 'Тестовая команда',
            'captain_id' => $captain->id,
        ]);

        $direction = Direction::create([
            'name' => 'Озеленение территорий',
            'slug' => 'greening',
            'placeholder_image' => '/assets/images/event-greening.jpg',
        ]);

        $application = new VolunteerApplication([
            'full_name' => 'Ернар Жандосов',
            'email' => 'ernar@example.com',
            'phone' => '+77021112233',
            'participation_format' => ParticipationFormat::Team,
            'team_name' => '  листопад  ',
            'direction_id' => $direction->id,
            'preferred_times' => ['Выходные дни'],
        ]);
        $application->status = VolunteerApplicationStatus::Pending;
        $application->save();

        $response = $this->actingAs($admin)->post("/applications/{$application->id}/approve");
        $response->assertRedirect('/applications');

        $this->assertDatabaseHas('users', [
            'email' => 'ernar@example.com',
            'must_change_password' => true,
        ]);

        $newUser = User::where('email', 'ernar@example.com')->firstOrFail();

        $this->assertDatabaseHas('team_join_requests', [
            'team_id' => $team->id,
            'user_id' => $newUser->id,
            'status' => JoinRequestStatus::Pending->value,
        ]);

        Mail::assertSent(VolunteerApprovedMail::class, fn ($mail) => $mail->hasTo('ernar@example.com'));
    }
}
