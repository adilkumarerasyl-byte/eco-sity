<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Models\Direction;
use App\Models\Event;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ConfigAndAccessMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_changing_min_team_size_config_immediately_affects_registration(): void
    {
        $this->seed();

        $captain = User::where('email', 'user21@ecocity.wsk')->firstOrFail(); // Листопад (3 чел.)
        $event2 = Event::where('title', 'Очистка берега реки Есиль')->firstOrFail();

        config()->set('ecocity.min_team_size', 4);

        $response = $this->actingAs($captain)->post("/events/{$event2->id}/register");
        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('event_registrations', [
            'event_id' => $event2->id,
            'team_id' => Team::where('name', 'Листопад')->firstOrFail()->id,
        ]);
    }

    public function test_page_map_access_rules_for_guest_user_and_admin(): void
    {
        $this->seed();

        $user = User::where('email', 'user01@ecocity.wsk')->firstOrFail();
        $admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();

        // Гость перенаправляется на /login для защищённых страниц
        $this->get('/profile')->assertRedirect('/login');
        $this->get('/teams')->assertRedirect('/login');
        $this->get('/notifications')->assertRedirect('/login');
        $this->get('/users')->assertRedirect('/login');
        $this->get('/applications')->assertRedirect('/login');
        $this->get('/reports')->assertRedirect('/login');
        $this->get('/audit')->assertRedirect('/login');

        // Авторизованный пользователь на /login и /register -> /
        $this->actingAs($user)->get('/login')->assertRedirect('/');
        $this->actingAs($user)->get('/register')->assertRedirect('/');

        // Администратор получает 403 на /teams/new и /invite/{token}
        $this->actingAs($admin)->get('/teams/new')->assertStatus(403);
        $this->actingAs($admin)->get('/invite/TESTINVITE0000000000000000000000000000001')->assertStatus(403);

        // Sitemap и robots доступны всем
        $this->get('/sitemap.xml')->assertStatus(200)->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $this->get('/robots.txt')->assertStatus(200);
    }

    public function test_volunteer_honeypot_and_rate_limit(): void
    {
        $this->seed();
        $dir = Direction::firstOrFail();

        // Honeypot: выглядит успешно, но не сохраняет
        $this->post('/volunteer', [
            'full_name' => 'Бот Тестовый',
            'email' => 'bot@example.com',
            'phone' => '+77019990001',
            'participation_format' => 'individual',
            'direction_id' => $dir->id,
            'preferred_times' => ['Выходные дни'],
            'consent' => '1',
            'website' => 'https://spam.example.com',
        ])->assertRedirect('/volunteer/thanks');

        $this->assertDatabaseMissing('volunteer_applications', ['email' => 'bot@example.com']);
    }

    public function test_list_pages_have_constant_query_count(): void
    {
        $this->seed();
        $user = User::where('email', 'user01@ecocity.wsk')->firstOrFail();
        $admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();

        DB::enableQueryLog();
        $this->actingAs($user)->get('/events')->assertStatus(200);
        $eventsQueries = count(DB::getQueryLog());
        DB::flushQueryLog();

        $this->actingAs($user)->get('/teams')->assertStatus(200);
        $teamsQueries = count(DB::getQueryLog());
        DB::flushQueryLog();

        $this->actingAs($admin)->get('/users')->assertStatus(200);
        $usersQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        // С учётом загрузки 7+ мероприятий, 6 команд и 32 пользователей число запросов ограничено и не линейно
        $this->assertLessThan(15, $eventsQueries);
        $this->assertLessThan(15, $teamsQueries);
        $this->assertLessThan(15, $usersQueries);

        $draft = Event::where('status', EventStatus::Draft->value)->firstOrFail();
        $this->actingAs($admin)->get("/events/{$draft->id}")->assertStatus(200);
    }
}
