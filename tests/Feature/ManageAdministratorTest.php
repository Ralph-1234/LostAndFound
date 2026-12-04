<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManageAdministratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_promotes_an_existing_account_after_operator_confirmation(): void
    {
        $user = User::factory()->create();

        $this->artisan('app:administrator', [
            'email' => $user->email,
            'action' => 'promote',
            '--operator' => 'test operator',
        ])
            ->expectsConfirmation("Confirm promote for {$user->email}?", 'yes')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'is_admin' => true,
        ]);
        $this->assertDatabaseHas('admin_audits', [
            'operator' => 'test operator',
            'target_user_id' => $user->id,
            'action' => 'promote',
        ]);
    }

    public function test_does_not_demote_the_final_active_administrator(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->artisan('app:administrator', [
            'email' => $admin->email,
            'action' => 'demote',
            '--operator' => 'test operator',
        ])
            ->expectsConfirmation("Confirm demote for {$admin->email}?", 'yes')
            ->assertFailed();

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'is_admin' => true,
        ]);
        $this->assertDatabaseMissing('admin_audits', [
            'target_user_id' => $admin->id,
            'action' => 'demote',
        ]);
    }
}
