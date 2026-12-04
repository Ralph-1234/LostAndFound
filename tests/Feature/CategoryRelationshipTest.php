<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryRelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_category_has_many_items(): void
    {
        $category = Category::factory()->create();
        Item::factory()->count(3)->for($category, 'category')->create();
        Item::factory()->create();

        $this->assertCount(3, $category->items);
        $this->assertTrue($category->items->every(fn (Item $item): bool => $item->category_id === $category->id));
    }

    public function test_an_item_belongs_to_a_category(): void
    {
        $category = Category::firstOrCreate(['name' => 'Keys']);
        $item = Item::factory()->for($category, 'category')->create();

        $this->assertSame('Keys', $item->category->name);
    }

    public function test_a_category_with_items_cannot_be_deleted(): void
    {
        $category = Category::factory()->create();
        $item = Item::factory()->for($category, 'category')->create();

        try {
            $category->delete();
            $this->fail('A category used by an item must be restricted from deletion.');
        } catch (QueryException) {
            $this->assertSame($category->id, $item->fresh()->category_id);
        }
    }

    public function test_renaming_a_category_updates_the_name_seen_by_its_items(): void
    {
        $category = Category::factory()->create(['name' => 'Old name']);
        $item = Item::factory()->for($category, 'category')->create();

        $category->update(['name' => 'New name']);

        $this->assertSame('New name', $item->fresh()->category->name);
    }

    public function test_an_item_cannot_reference_a_category_that_does_not_exist(): void
    {
        $this->expectException(QueryException::class);

        Item::factory()->create(['category_id' => 9999]);
    }
}
