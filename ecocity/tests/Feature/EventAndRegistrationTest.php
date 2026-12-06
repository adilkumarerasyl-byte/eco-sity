<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\JoinRequestStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Mail\EventCancelledMail;
use App\Models\Direction;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\TeamMember;
use App\Models\User;
use App\Support\DateTimeHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EventAndRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private Direction $direction;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->direction = Direction::create([
            'name' => 'Уборка парков и скверов',
            'slug' => 'parks',
            'placeholder_image' => '/assets/images/event-park.jpg',
        ]);

        $this->admin = new User([
            'name' => 'Админ',
            'email' => 'admin@ecocity.wsk',
            'phone' => '+77010000098',
            'password' => Hash::make('adminpass'),
        ]);
        $this->admin->role = UserRole::Admin;
        $this->admin->save();
    }

    private function makeUser(int $idx): User
    {
        $u = new User([
            'name' => "User {$idx}",
            'email' => "u{$idx}@ecocity.wsk",
            'phone' => '+7701999'.str_pad((string) $idx, 4, '0', STR_PAD_LEFT),
            'password' => Hash::make('pass1234'),
        ]);
        $u->role = UserRole::User;
        $u->save();

        return $u;
    }

    private function makeTeam(string $name, int $size, int $startUserIdx): array
    {
        $users = [];
        for ($i = 0; $i < $size; $i++) {
            $users[] = $this->makeUser($startUserIdx + $i);
        }
        $team = Team::create(['name' => $name, 'captain_id' => $users[0]->id]);
        foreach ($users as $idx => $u) {
            TeamMember::create([
                'team_id' => $team->id,
                'user_id' => $u->id,
                'is_captain' => $idx === 0,
                'joined_at' => now()->subDays(5),
            ]);
        }

        return ['team' => $team, 'captain' => $users[0], 'members' => $users];
    }

    private function makeEvent(EventStatus $status, int $maxParticipants = 10, int $startDays = 5, int $regEndDays = 3): Event
    {
        $e = new Event([
            'title' => 'Тестовый субботник',
            'direction_id' => $this->direction->id,
            'description' => str_repeat('Подробное описание экологического мероприятия. ', 2),
            'starts_at' => now()->addDays($startDays)->setTime(10, 0),
            'ends_at' => now()->addDays($startDays)->setTime(14, 0),
            'location' => 'Центральный парк',
            'max_participants' => $maxParticipants,
            'registration_starts_at' => now()->subDays(2),
            'registration_ends_at' => now()->addDays($regEndDays),
            'version' => 1,
            'created_by' => $this->admin->id,
        ]);
        $e->status = $status;
        $e->save();

        return $e;
    }

    public function test_regular_user_gets_403_on_admin_routes_and_404_on_draft_event(): void
    {
        $user = $this->makeUser(1);
        $draft = $this->makeEvent(EventStatus::Draft);

        $this->actingAs($user)->get('/events/new')->assertStatus(403);
        $this->actingAs($user)->get('/users')->assertStatus(403);
        $this->actingAs($user)->get('/audit')->assertStatus(403);
        $this->actingAs($user)->post("/events/{$draft->id}/status", ['status' => EventStatus::RegistrationOpen->value])->assertStatus(403);
        $this->actingAs($user)->get("/events/{$draft->id}")->assertStatus(404);
    }

    #[DataProvider('invalidTransitionsProvider')]
    public function test_invalid_status_transitions_are_rejected(EventStatus $from, EventStatus $to): void
    {
        $event = $this->makeEvent($from);

        $response = $this->actingAs($this->admin)->post("/events/{$event->id}/status", [
            'status' => $to->value,
            'comment' => 'Тестовый комментарий достаточной длины',
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('events', ['id' => $event->id, 'status' => $from->value]);
    }

    public static function invalidTransitionsProvider(): array
    {
        return [
            [EventStatus::Draft, EventStatus::RegistrationClosed],
            [EventStatus::Draft, EventStatus::Completed],
            [EventStatus::RegistrationOpen, EventStatus::Completed],
            [EventStatus::RegistrationClosed, EventStatus::Draft],
            [EventStatus::Completed, EventStatus::RegistrationOpen],
            [EventStatus::Completed, EventStatus::Cancelled],
            [EventStatus::Cancelled, EventStatus::RegistrationOpen],
            [EventStatus::Cancelled, EventStatus::Draft],
        ];
    }

    public function test_cannot_complete_event_before_ends_at(): void
    {
        $event = $this->makeEvent(EventStatus::RegistrationClosed, 10, 5, 3);

        $response = $this->actingAs($this->admin)->post("/events/{$event->id}/status", [
            'status' => EventStatus::Completed->value,
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('events', ['id' => $event->id, 'status' => EventStatus::RegistrationClosed->value]);
    }

    public function test_registration_rules_seats_overlap_min_size_and_expired_period(): void
    {
        $t1 = $this->makeTeam('Команда 4', 4, 10);
        $t2 = $this->makeTeam('Команда 3', 3, 20);
        $tSolo = $this->makeTeam('Один', 1, 30);

        $event = $this->makeEvent(EventStatus::RegistrationOpen, 5, 5, 3);
        $overlapEvent = $this->makeEvent(EventStatus::RegistrationOpen, 20, 5, 3);

        // Команда меньше min_team_size (2) отклоняется
        $this->actingAs($tSolo['captain'])->post("/events/{$event->id}/register")->assertSessionHas('error');
        $this->assertDatabaseCount('event_registrations', 0);

        // Команда 4 чел. проходит (свободно 5 -> остаётся 1)
        $this->actingAs($t1['captain'])->post("/events/{$event->id}/register")->assertSessionHas('success');
        $this->assertDatabaseHas('event_registrations', ['event_id' => $event->id, 'team_id' => $t1['team']->id, 'status' => RegistrationStatus::Confirmed->value]);

        // Пересечение по времени отклоняется
        $this->actingAs($t1['captain'])->post("/events/{$overlapEvent->id}/register")->assertSessionHas('error');

        // Нехватка мест (требуется 3, доступно 1) не подтверждается
        $this->actingAs($t2['captain'])->post("/events/{$event->id}/register")->assertSessionHas('offer_waitlist', true);
        $this->assertDatabaseMissing('event_registrations', ['event_id' => $event->id, 'team_id' => $t2['team']->id]);

        // Истекший период регистрации отклоняется без запуска планировщика
        $expiredEvent = $this->makeEvent(EventStatus::RegistrationOpen, 20, 10, -1);
        $this->actingAs($t2['captain'])->post("/events/{$expiredEvent->id}/register")->assertSessionHas('error');
    }

    public function test_cancel_registration_promotes_fitting_waitlist_team_preserving_non_fitting_order(): void
    {
        $tBig = $this->makeTeam('Большая 6', 6, 10);
        $tHuge = $this->makeTeam('Огромная 8', 8, 20);
        $tSmall = $this->makeTeam('Малая 4', 4, 40);

        $event = $this->makeEvent(EventStatus::RegistrationOpen, 6, 5, 3);
        $this->actingAs($tBig['captain'])->post("/events/{$event->id}/register");

        // В листе ожидания: сначала 8 чел., потом 4 чел.
        $this->actingAs($tHuge['captain'])->post("/events/{$event->id}/waitlist");
        $this->actingAs($tSmall['captain'])->post("/events/{$event->id}/waitlist");

        // Большая 6 отменяет -> освобождается 6 мест -> 8 не помещается (остаётся в очереди), 4 подтверждается!
        $this->actingAs($tBig['captain'])->post("/events/{$event->id}/cancel-registration")->assertSessionHas('success');

        $this->assertDatabaseHas('event_registrations', ['event_id' => $event->id, 'team_id' => $tHuge['team']->id, 'status' => RegistrationStatus::Waitlisted->value]);
        $this->assertDatabaseHas('event_registrations', ['event_id' => $event->id, 'team_id' => $tSmall['team']->id, 'status' => RegistrationStatus::Confirmed->value]);
    }

    public function test_approving_join_request_exceeding_event_limit_rolls_back(): void
    {
        $t1 = $this->makeTeam('Команда 3', 3, 10);
        $applicant = $this->makeUser(50);

        $event = $this->makeEvent(EventStatus::RegistrationOpen, 3, 5, 3);
        $this->actingAs($t1['captain'])->post("/events/{$event->id}/register");

        $req = new TeamJoinRequest(['team_id' => $t1['team']->id, 'user_id' => $applicant->id]);
        $req->status = JoinRequestStatus::Pending;
        $req->save();

        $this->actingAs($t1['captain'])->post("/join-requests/{$req->id}/approve")->assertSessionHas('error');

        $this->assertDatabaseHas('team_join_requests', ['id' => $req->id, 'status' => JoinRequestStatus::Pending->value]);
        $this->assertDatabaseMissing('team_members', ['team_id' => $t1['team']->id, 'user_id' => $applicant->id]);
    }

    public function test_leaving_team_with_closed_event_blocked_and_captain_disband_rules(): void
    {
        $t1 = $this->makeTeam('Листопад', 2, 10);
        $closedEvent = $this->makeEvent(EventStatus::RegistrationClosed, 10, 5, -1);

        $reg = new EventRegistration(['event_id' => $closedEvent->id, 'team_id' => $t1['team']->id, 'team_size' => 2, 'confirmed_at' => now()]);
        $reg->status = RegistrationStatus::Confirmed;
        $reg->save();

        // Обычный участник не может выйти при закрытой регистрации
        $this->actingAs($t1['members'][1])->post("/teams/{$t1['team']->id}/leave")->assertSessionHas('error');
        $this->assertDatabaseHas('team_members', ['team_id' => $t1['team']->id, 'user_id' => $t1['members'][1]->id, 'left_at' => null]);

        // Капитан не может выйти, пока есть другие участники
        $this->actingAs($t1['captain'])->post("/teams/{$t1['team']->id}/leave")->assertSessionHas('error');

        // Единственный участник-капитан расформировывает команду
        $tSolo = $this->makeTeam('Соло', 1, 30);
        $this->actingAs($tSolo['captain'])->post("/teams/{$tSolo['team']->id}/leave")->assertRedirect('/teams');
        $this->assertNotNull(Team::find($tSolo['team']->id)->disbanded_at);
    }

    public function test_cancelling_event_updates_registrations_and_queues_emails(): void
    {
        Queue::fake();

        $t1 = $this->makeTeam('Команда А', 2, 10);
        $event = $this->makeEvent(EventStatus::RegistrationOpen, 10, 5, 3);
        $this->actingAs($t1['captain'])->post("/events/{$event->id}/register");

        $this->actingAs($this->admin)->post("/events/{$event->id}/status", [
            'status' => EventStatus::Cancelled->value,
            'comment' => 'Сильное ухудшение погодных условий',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $event->id,
            'team_id' => $t1['team']->id,
            'status' => RegistrationStatus::CancelledByEvent->value,
        ]);

        Queue::assertPushed(SendQueuedMailable::class, function ($job): bool {
            return $job->mailable instanceof EventCancelledMail;
        });
    }

    public function test_optimistic_locking_prevents_stale_overwrite(): void
    {
        $event = $this->makeEvent(EventStatus::Draft, 20, 5, 3);

        $payload = [
            'title' => 'Обновлённое название мероприятия',
            'direction_id' => $this->direction->id,
            'description' => str_repeat('Новое описание мероприятия для проверки блокировки. ', 2),
            'starts_at' => DateTimeHelper::formatInputAlmaty($event->starts_at),
            'ends_at' => DateTimeHelper::formatInputAlmaty($event->ends_at),
            'location' => 'Новый адрес',
            'max_participants' => 25,
            'registration_starts_at' => DateTimeHelper::formatInputAlmaty($event->registration_starts_at),
            'registration_ends_at' => DateTimeHelper::formatInputAlmaty($event->registration_ends_at),
            'version' => 1,
        ];

        // Первое сохранение (версия 1 -> 2)
        $this->actingAs($this->admin)->put("/events/{$event->id}", $payload)->assertRedirect("/events/{$event->id}");

        // Второе сохранение с устаревшей версией 1 отклоняется
        $payload['title'] = 'Перезаписанное название';
        $this->actingAs($this->admin)->put("/events/{$event->id}", $payload)->assertSessionHas('error');

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'title' => 'Обновлённое название мероприятия',
            'version' => 2,
        ]);
    }

    public function test_close_registrations_command_is_idempotent_and_expires_waitlist(): void
    {
        $t1 = $this->makeTeam('Ожидающая', 2, 10);
        $event = $this->makeEvent(EventStatus::RegistrationOpen, 10, 5, -1);

        $reg = new EventRegistration(['event_id' => $event->id, 'team_id' => $t1['team']->id, 'team_size' => 2, 'waitlisted_at' => now()->subDay()]);
        $reg->status = RegistrationStatus::Waitlisted;
        $reg->save();

        $this->artisan('events:close-registrations')
            ->expectsOutput('Обработано мероприятий: 1')
            ->assertExitCode(0);

        $this->assertDatabaseHas('events', ['id' => $event->id, 'status' => EventStatus::RegistrationClosed->value]);
        $this->assertDatabaseHas('event_registrations', ['id' => $reg->id, 'status' => RegistrationStatus::WaitlistExpired->value]);

        // Повторный запуск ничего не меняет
        $this->artisan('events:close-registrations')
            ->expectsOutput('Обработано мероприятий: 0')
            ->assertExitCode(0);
    }
}
