<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Claim;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CategoryClaimsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_category_reaches_its_claims_through_its_items(): void
    {
        $category = Category::firstOrCreate(['name' => 'Keys']);
        $item = Item::factory()->for($category, 'categoryModel')->create();
        Claim::factory()->for($item)->create();

        $otherItem = Item::factory()->for(Category::firstOrCreate(['name' => 'Books']), 'categoryModel')->create();
        Claim::factory()->for($otherItem)->create();

        $this->assertCount(1, $category->claims);
        $this->assertSame($item->id, $category->claims->firstOrFail()->item_id);
    }

    public function test_the_page_shows_the_claims_reached_through_the_items(): void
    {
        $category = Category::firstOrCreate(['name' => 'Keys']);
        $item = Item::factory()->for($category, 'categoryModel')->create(['title' => 'Dorm Key with Red Lanyard']);
        Claim::factory()->for($item)->create(['proof_description' => 'There is a red keychain with a small bell attached.']);

        $this->get(route('categories.claims', $category))
            ->assertOk()
            ->assertSee('Keys')
            ->assertSee('Dorm Key with Red Lanyard')
            ->assertSee('There is a red keychain with a small bell attached.');
    }

    public function test_a_category_with_no_items_renders_without_error(): void
    {
        $category = Category::firstOrCreate(['name' => 'Clothing']);

        $this->get(route('categories.claims', $category))->assertOk();
    }

    public function test_the_page_runs_the_same_number_of_queries_for_more_items(): void
    {
        $category = Category::firstOrCreate(['name' => 'Bags']);

        $countQueries = function () use ($category): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('categories.claims', $category))->assertOk();
            $count = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $count;
        };

        Item::factory()->count(2)->for($category, 'categoryModel')->create()
            ->each(fn (Item $item) => Claim::factory()->for($item)->create());
        $small = $countQueries();

        Item::factory()->count(10)->for($category, 'categoryModel')->create()
            ->each(fn (Item $item) => Claim::factory()->for($item)->create());
        $large = $countQueries();

        $this->assertSame($small, $large);
    }
}
