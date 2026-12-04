<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_does_not_grant_administrator_access(): void
    {
        $this->post('/register', [
            'name' => 'Campus User',
            'email' => 'campus.user@example.test',
            'password' => 'safe-example-password',
            'password_confirmation' => 'safe-example-password',
            'is_admin' => true,
        ])->assertRedirect(route('home'));

        $this->assertDatabaseHas('users', [
            'email' => 'campus.user@example.test',
            'is_admin' => false,
        ]);
    }
}
