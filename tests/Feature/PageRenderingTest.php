<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Item;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageRenderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_its_page_content(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('University of Baguio Lost & Found', false)
            ->assertSee('Active Lost Reports');
    }

    public function test_report_item_navigation_is_visible_only_after_authentication(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('>Report Item</a>', false);

        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('items.create').'"', false)
            ->assertSee('>Report Item</a>', false);

        $inactiveUser = User::factory()->create(['is_active' => false]);
        $this->actingAs($inactiveUser)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('>Report Item</a>', false);
    }

    public function test_guest_cannot_open_the_report_form_directly(): void
    {
        $this->get(route('items.create'))
            ->assertRedirect(route('login'));
    }

    public function test_found_items_page_renders_its_page_content(): void
    {
        $this->get('/found-items')
            ->assertOk()
            ->assertSee('Found Items Directory')
            ->assertSee('Search');
    }

    public function test_public_item_page_does_not_show_the_reporters_name(): void
    {
        $reporter = User::factory()->create(['name' => 'Private Reporter Name']);
        $item = Item::factory()->for($reporter)->for(Category::factory(), 'categoryModel')->create();

        $this->get(route('items.show', $item))
            ->assertOk()
            ->assertDontSee('Private Reporter Name');
    }

    public function test_report_form_renders_for_an_authenticated_user(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)
            ->get(route('items.report'))
            ->assertOk()
            ->assertSee('Submit Item Report')
            ->assertSee('Report Type');
    }

    public function test_admin_dashboard_renders_for_an_administrator(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Admin Dashboard')
            ->assertSee('All Reported Items');
    }

    public function test_login_page_renders_its_page_content(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Login to UB Lost & Found', false)
            ->assertSee('Remember me');
    }

    public function test_registration_page_renders_its_page_content(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Create an Account')
            ->assertSee('Confirm Password');
    }

    public function test_own_claims_page_renders_for_an_authenticated_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/my-claims')
            ->assertOk()
            ->assertSee('My Claim Requests (Found Items)')
            ->assertSee("You haven't submitted any claims yet.", false);
    }
}
