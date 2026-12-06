<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_rejects_duplicate_email_case_insensitively(): void
    {
        $user = new User([
            'name' => 'Иван Иванов',
            'email' => 'ivan@example.com',
            'phone' => '+77011234567',
            'password' => Hash::make('Secret123'),
        ]);
        $user->role = UserRole::User;
        $user->save();

        $response = $this->post('/register', [
            'name' => 'Иван Петров',
            'email' => '  IVAN@EXAMPLE.COM ',
            'phone' => '+77019998877',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_phone_is_normalized_in_different_formats(): void
    {
        $response = $this->post('/register', [
            'name' => 'Айгерим Садыкова',
            'email' => 'aigerim@example.com',
            'phone' => '8 (701) 123-45-67',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ]);

        $response->assertRedirect('/teams');
        $this->assertDatabaseHas('users', [
            'email' => 'aigerim@example.com',
            'phone' => '+77011234567',
        ]);
    }

    public function test_blocked_user_cannot_login(): void
    {
        $user = new User([
            'name' => 'Заблокированный',
            'email' => 'blocked@example.com',
            'phone' => '+77015554433',
            'password' => Hash::make('Secret123'),
        ]);
        $user->role = UserRole::User;
        $user->is_blocked = true;
        $user->blocked_reason = 'Нарушение правил';
        $user->save();

        $response = $this->post('/login', [
            'email' => 'blocked@example.com',
            'password' => 'Secret123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_logout_get_returns_405(): void
    {
        $response = $this->get('/logout');
        $response->assertStatus(405);
    }
}
