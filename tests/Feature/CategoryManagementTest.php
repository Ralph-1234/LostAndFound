<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_category_index_lists_categories_with_their_counts(): void
    {
        Category::factory()->create(['name' => 'Umbrellas']);

        $this->get(route('categories.index'))
            ->assertOk()
            ->assertSee('Umbrellas');
    }

    public function test_an_admin_can_open_the_create_form(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('categories.create'))
            ->assertOk()
            ->assertSee('name="name"', false)
            ->assertSee('name="office_location"', false);
    }

    public function test_an_admin_can_open_the_edit_form_with_the_record_filled_in(): void
    {
        $category = Category::factory()->create(['name' => 'Umbrellas']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('categories.edit', $category))
            ->assertOk()
            ->assertSee('value="Umbrellas"', false);
    }

    public function test_an_admin_can_create_a_category(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('categories.store'), [
                'name' => 'Umbrellas',
                'office_location' => 'Security Office (UB GYM)',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('categories', ['name' => 'Umbrellas']);
    }

    public function test_a_user_who_is_not_an_admin_cannot_open_the_create_form(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('categories.create'))
            ->assertForbidden();
    }

    public function test_a_guest_is_sent_to_login_from_the_create_form(): void
    {
        $this->get(route('categories.create'))
            ->assertRedirect(route('login'));
    }
}
