<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Claim;
use App\Models\Item;
use App\Models\ItemStatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ItemHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_review_an_archived_items_history(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $item = Item::query()->create([
            'user_id' => User::factory()->create()->id,
            'title' => 'Synthetic history item',
            'category_id' => Category::firstOrCreate(['name' => 'Other'])->id,
            'description' => 'Synthetic history item description',
            'location' => 'Synthetic test location',
            'date_reported' => now()->toDateString(),
            'type' => 'lost',
            'status' => 'resolved',
        ]);
        ItemStatusHistory::query()->create([
            'item_id' => $item->id,
            'actor_id' => $admin->id,
            'event' => 'item_reopened',
            'from_status' => 'resolved',
            'to_status' => 'open',
            'reason' => 'Synthetic administrative correction',
        ]);
        $item->delete();

        $this->actingAs($admin)
            ->get(route('admin.items.history', $item))
            ->assertOk()
            ->assertSee('Synthetic history item')
            ->assertSee('item reopened')
            ->assertSee('Synthetic administrative correction');
    }

    public function test_administrator_history_displays_claim_decision_without_private_claim_details(): void
    {
        $admin = User::factory()->create(['name' => 'Synthetic Admin Reviewer']);
        $admin->forceFill(['is_admin' => true])->save();
        $item = Item::query()->create([
            'user_id' => User::factory()->create()->id,
            'title' => 'Synthetic claim audit item',
            'category_id' => Category::firstOrCreate(['name' => 'Other'])->id,
            'description' => 'Synthetic claim audit description',
            'location' => 'Synthetic test location',
            'date_reported' => now()->toDateString(),
            'type' => 'found',
            'status' => 'claimed',
        ]);
        $claimant = User::factory()->create(['name' => 'Synthetic Claimant']);
        $claim = Claim::query()->create([
            'item_id' => $item->id,
            'user_id' => $claimant->id,
            'proof_description' => 'Private synthetic ownership proof',
            'contact_info' => 'private synthetic contact',
            'status' => 'rejected',
        ]);
        ItemStatusHistory::query()->create([
            'item_id' => $item->id,
            'claim_id' => $claim->id,
            'actor_id' => $admin->id,
            'event' => 'claim_auto_rejected',
            'from_status' => 'pending',
            'to_status' => 'rejected',
            'reason' => 'Another claim was approved.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.items.history', $item))
            ->assertOk()
            ->assertSee('claim auto rejected')
            ->assertSee('pending → rejected')
            ->assertSee('Synthetic Admin Reviewer')
            ->assertSee('Synthetic Claimant')
            ->assertSee('Another claim was approved.')
            ->assertDontSee('Private synthetic ownership proof')
            ->assertDontSee('private synthetic contact');
    }
}
