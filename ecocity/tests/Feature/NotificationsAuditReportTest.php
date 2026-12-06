<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Event;
use App\Models\User;
use App\Notifications\EcoCityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NotificationsAuditReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_mark_other_users_notification_as_read(): void
    {
        $u1 = new User(['name' => 'U1', 'email' => 'u1@wsk.kz', 'phone' => '+77010000201', 'password' => Hash::make('pass1234')]);
        $u1->role = UserRole::User;
        $u1->save();

        $u2 = new User(['name' => 'U2', 'email' => 'u2@wsk.kz', 'phone' => '+77010000202', 'password' => Hash::make('pass1234')]);
        $u2->role = UserRole::User;
        $u2->save();

        $u1->notify(new EcoCityNotification('Заголовок', 'Текст уведомления', '/teams', 'teams'));
        $notification = $u1->notifications()->firstOrFail();

        $this->actingAs($u2)->post("/notifications/{$notification->id}/read")->assertStatus(404);
        $this->actingAs($u1)->post("/notifications/{$notification->id}/read")->assertRedirect('/notifications');

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_admin_can_access_reports_and_csv_export_with_utf8_bom(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();
        $completedEvent = Event::where('title', 'Весенняя уборка набережной')->firstOrFail();

        $this->actingAs($admin)->get('/reports')->assertStatus(200);
        $this->actingAs($admin)->get("/reports/events/{$completedEvent->id}")->assertStatus(200);

        $csvResponse = $this->actingAs($admin)->get("/reports/events/{$completedEvent->id}.csv");
        $csvResponse->assertStatus(200);
        $content = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Мероприятие;Команда;Участник', $content);
    }
}
