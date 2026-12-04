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
        Item::factory()->count(3)->for($category, 'categoryModel')->create();
        Item::factory()->create();

        $this->assertCount(3, $category->items);
        $this->assertTrue($category->items->every(fn (Item $item): bool => $item->category_id === $category->id));
    }

    public function test_an_item_belongs_to_a_category(): void
    {
        $category = Category::firstOrCreate(['name' => 'Keys']);
        $item = Item::factory()->for($category, 'categoryModel')->create();

        $this->assertSame('Keys', $item->categoryModel->name);
    }

    public function test_deleting_a_category_leaves_its_items_without_one(): void
    {
        $category = Category::factory()->create();
        $item = Item::factory()->for($category, 'categoryModel')->create();

        $category->delete();

        $this->assertNull($item->fresh()->category_id);
    }

    public function test_an_item_cannot_reference_a_category_that_does_not_exist(): void
    {
        $this->expectException(QueryException::class);

        Item::factory()->create(['category_id' => 9999]);
    }
}
