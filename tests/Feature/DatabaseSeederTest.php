<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_fills_each_main_table_with_at_least_ten_rows(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThanOrEqual(10, User::count());
        $this->assertGreaterThanOrEqual(10, Item::count());
        $this->assertGreaterThanOrEqual(10, Claim::count());
    }

    public function test_seeder_creates_demo_admin_and_normal_accounts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@example.com')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->is_admin);

        $user = User::where('email', 'user@example.com')->first();
        $this->assertNotNull($user);
        $this->assertFalse($user->is_admin);
    }
}
