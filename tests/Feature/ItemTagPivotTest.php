<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Tag;
use App\Models\User;
use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ItemTagPivotTest extends TestCase
{
    use RefreshDatabase;

    public function test_updating_item_without_a_tag_selection_keeps_tags_and_notes(): void
    {
        $user = User::factory()->create();
        $item = Item::factory()->for($user)->for(Category::factory(), 'categoryModel')->create();
        $tag = Tag::factory()->create();
        $item->tags()->attach($tag, ['tag_note' => 'Preserve this note.']);

        $this->actingAs($user)
            ->patch(route('items.update', $item), $this->validUpdate($item))
            ->assertRedirect(route('items.my'));

        $this->assertSame('Preserve this note.', $item->fresh()->tags->firstOrFail()->pivot->tag_note);
        $this->assertDatabaseCount('item_tag', 1);
    }

    public function test_updating_item_can_remove_one_tag_and_keep_the_other_note(): void
    {
        $user = User::factory()->create();
        $item = Item::factory()->for($user)->for(Category::factory(), 'categoryModel')->create();
        $kept = Tag::factory()->create();
        $removed = Tag::factory()->create();
        $item->tags()->attach([
            $kept->id => ['tag_note' => 'Keep this note.'],
            $removed->id => ['tag_note' => 'Remove this note.'],
        ]);

        $this->actingAs($user)
            ->patch(route('items.update', $item), $this->validUpdate($item, ['tags' => [$kept->id]]))
            ->assertRedirect(route('items.my'));

        $this->assertSame([$kept->id], $item->fresh()->tags->pluck('id')->all());
        $this->assertSame('Keep this note.', $item->fresh()->tags->firstOrFail()->pivot->tag_note);
    }

    public function test_updating_item_can_explicitly_remove_all_tags(): void
    {
        $user = User::factory()->create();
        $item = Item::factory()->for($user)->for(Category::factory(), 'categoryModel')->create();
        $item->tags()->attach(Tag::factory()->create(), ['tag_note' => 'Clear me.']);

        $this->actingAs($user)
            ->patch(route('items.update', $item), $this->validUpdate($item, ['clear_tags' => '1']))
            ->assertRedirect(route('items.my'));

        $this->assertCount(0, $item->fresh()->tags);
    }

    /** @return array<string, mixed> */
    private function validUpdate(Item $item, array $overrides = []): array
    {
        return array_merge([
            'title' => 'Updated test item',
            'type' => $item->type,
            'category_id' => $item->category_id,
            'location' => $item->location,
            'date_reported' => $item->date_reported->toDateString(),
            'description' => 'An updated item description.',
        ], $overrides);
    }

    public function test_an_item_has_many_tags_with_pivot_data(): void
    {
        $item = Item::factory()->create();
        $tag = Tag::factory()->create(['name' => 'Has a sticker']);
        $noter = User::factory()->create();

        $item->tags()->attach($tag, [
            'tag_note' => 'Department logo on the back cover.',
            'is_primary' => true,
        ]);

        $attached = $item->fresh()->tags->firstOrFail();

        $this->assertSame('Has a sticker', $attached->name);
        $this->assertSame('Department logo on the back cover.', $attached->pivot->tag_note);
        $this->assertTrue((bool) $attached->pivot->is_primary);
    }

    public function test_a_tag_has_many_items(): void
    {
        $tag = Tag::factory()->create();
        $items = Item::factory()->count(2)->create();

        foreach ($items as $item) {
            $item->tags()->attach($tag, ['tag_note' => 'Seen on this item.']);
        }

        $this->assertCount(2, $tag->fresh()->items);
    }

    public function test_the_same_tag_cannot_be_attached_to_one_item_twice(): void
    {
        $item = Item::factory()->create();
        $tag = Tag::factory()->create();

        $item->tags()->attach($tag, ['tag_note' => 'First note.']);

        $this->expectException(QueryException::class);

        $item->tags()->attach($tag, ['tag_note' => 'Second note.']);
    }

    public function test_sync_detaches_tags_left_out_of_the_selection(): void
    {
        $item = Item::factory()->create();
        $kept = Tag::factory()->create();
        $removed = Tag::factory()->create();

        $item->tags()->attach([$kept->id => ['tag_note' => 'Keep.'], $removed->id => ['tag_note' => 'Drop.']]);

        $item->tags()->sync([$kept->id => ['tag_note' => 'Keep.']]);

        $this->assertSame([$kept->id], $item->fresh()->tags->pluck('id')->all());
    }

    public function test_update_existing_pivot_changes_the_note_without_reattaching(): void
    {
        $item = Item::factory()->create();
        $tag = Tag::factory()->create();

        $item->tags()->attach($tag, ['tag_note' => 'Original note.']);
        $attachedAt = $item->fresh()->tags->firstOrFail()->pivot->created_at;

        $item->tags()->updateExistingPivot($tag->id, ['tag_note' => 'Corrected note.']);

        $pivot = $item->fresh()->tags->firstOrFail()->pivot;

        $this->assertSame('Corrected note.', $pivot->tag_note);
        $this->assertEquals($attachedAt, $pivot->created_at);
        $this->assertDatabaseCount('item_tag', 1);
    }
}
