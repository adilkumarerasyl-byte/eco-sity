<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_protected_routes(): void
    {
        foreach (['/profile', '/teams', '/notifications', '/users', '/reports', '/audit'] as $uri) {
            $this->get($uri)->assertRedirect('/login');
        }
    }
}
