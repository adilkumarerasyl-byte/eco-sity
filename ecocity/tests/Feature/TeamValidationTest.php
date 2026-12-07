<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TeamValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_team_creation_validates_name_and_allows_valid_payload(): void
    {
        $user = new User([
            'name' => 'Данияр Тестов',
            'email' => 'daniyar@example.com',
            'phone' => '+77015551122',
            'password' => Hash::make('Secret123'),
        ]);
        $user->role = UserRole::User;
        $user->save();

        $this->actingAs($user)
            ->post('/teams', ['name' => 'АБ', 'description' => 'Слишком короткое название'])
            ->assertSessionHasErrors('name');

        $this->actingAs($user)
            ->post('/teams', ['name' => 'Зелёный вектор', 'description' => 'Команда волонтёров'])
            ->assertRedirect();

        $this->assertDatabaseHas('teams', ['name' => 'Зелёный вектор']);
    }
}
