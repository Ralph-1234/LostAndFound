<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ItemArchiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_archiving_hides_item_publicly_and_preserves_claim_history_for_admins(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $item = Item::query()->create([
            'user_id' => User::factory()->create()->id,
            'title' => 'Synthetic archived item',
            'category_id' => Category::firstOrCreate(['name' => 'Other'])->id,
            'description' => 'Synthetic archive test item',
            'location' => 'Synthetic test location',
            'date_reported' => now()->toDateString(),
            'type' => 'found',
            'status' => 'open',
        ]);
        $claimant = User::factory()->create();
        $claim = Claim::query()->create([
            'item_id' => $item->id,
            'user_id' => $claimant->id,
            'proof_description' => 'Synthetic claim proof',
            'contact_info' => 'synthetic test contact',
            'status' => 'rejected',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.items.destroy', $item))
            ->assertRedirect();

        $this->assertSoftDeleted('items', ['id' => $item->id]);
        $this->assertDatabaseHas('claims', [
            'id' => $claim->id,
            'item_id' => $item->id,
            'status' => 'rejected',
        ]);

        $this->get('/found-items')
            ->assertOk()
            ->assertDontSee('Synthetic archived item');

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Synthetic archived item')
            ->assertSee('archived');
    }

    public function test_admin_can_reject_a_pending_claim_for_an_archived_item(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $item = Item::query()->create([
            'user_id' => User::factory()->create()->id,
            'title' => 'Synthetic archived claim item',
            'category_id' => Category::firstOrCreate(['name' => 'Other'])->id,
            'description' => 'Synthetic archived claim description',
            'location' => 'Synthetic test location',
            'date_reported' => now()->toDateString(),
            'type' => 'found',
            'status' => 'open',
        ]);
        $claimant = User::factory()->create();
        $claim = Claim::query()->create([
            'item_id' => $item->id,
            'user_id' => $claimant->id,
            'proof_description' => 'Synthetic archived claim proof',
            'contact_info' => 'synthetic test contact',
            'status' => 'pending',
            'active_key' => $item->id.':'.$claimant->id,
        ]);
        $item->delete();

        $this->actingAs($admin)
            ->patch(route('admin.claims.update', $claim), [
                'status' => 'rejected',
                'decision_reason' => 'Insufficient matching details',
            ])
            ->assertRedirect();

        $this->assertSoftDeleted('items', ['id' => $item->id]);
        $this->assertDatabaseHas('claims', [
            'id' => $claim->id,
            'status' => 'rejected',
            'active_key' => null,
            'decision_reason' => 'Insufficient matching details',
        ]);
        $this->assertDatabaseHas('item_status_histories', [
            'item_id' => $item->id,
            'claim_id' => $claim->id,
            'actor_id' => $admin->id,
            'event' => 'claim_rejected',
            'from_status' => 'pending',
            'to_status' => 'rejected',
            'reason' => 'Insufficient matching details',
        ]);
    }

    public function test_admin_cannot_approve_a_pending_claim_for_an_archived_item(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $item = Item::query()->create([
            'user_id' => User::factory()->create()->id,
            'title' => 'Synthetic archived approval item',
            'category_id' => Category::firstOrCreate(['name' => 'Other'])->id,
            'description' => 'Synthetic archived approval description',
            'location' => 'Synthetic test location',
            'date_reported' => now()->toDateString(),
            'type' => 'found',
            'status' => 'open',
        ]);
        $claimant = User::factory()->create();
        $claim = Claim::query()->create([
            'item_id' => $item->id,
            'user_id' => $claimant->id,
            'proof_description' => 'Synthetic archived approval proof',
            'contact_info' => 'synthetic test contact',
            'status' => 'pending',
            'active_key' => $item->id.':'.$claimant->id,
        ]);
        $item->delete();

        $this->actingAs($admin)
            ->patch(route('admin.claims.update', $claim), ['status' => 'approved'])
            ->assertConflict();

        $this->assertSoftDeleted('items', ['id' => $item->id]);
        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'status' => 'open',
        ]);
        $this->assertDatabaseHas('claims', [
            'id' => $claim->id,
            'status' => 'pending',
            'active_key' => $item->id.':'.$claimant->id,
        ]);
        $this->assertDatabaseCount('item_status_histories', 0);
    }

    public function test_admin_can_cancel_an_approved_claim_for_an_archived_item(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $item = Item::query()->create([
            'user_id' => User::factory()->create()->id,
            'title' => 'Synthetic archived cancellation item',
            'category_id' => Category::firstOrCreate(['name' => 'Other'])->id,
            'description' => 'Synthetic archived cancellation description',
            'location' => 'Synthetic test location',
            'date_reported' => now()->toDateString(),
            'type' => 'found',
            'status' => 'claimed',
        ]);
        $claimant = User::factory()->create();
        $claim = Claim::query()->create([
            'item_id' => $item->id,
            'user_id' => $claimant->id,
            'proof_description' => 'Synthetic archived cancellation proof',
            'contact_info' => 'synthetic test contact',
            'status' => 'approved',
            'active_key' => $item->id.':'.$claimant->id,
        ]);
        $item->delete();

        $this->actingAs($admin)
            ->patch(route('admin.claims.cancel', $claim), ['reason' => 'Handover could not be confirmed'])
            ->assertRedirect();

        $this->assertSoftDeleted('items', ['id' => $item->id]);
        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'status' => 'claimed',
        ]);
        $this->assertDatabaseHas('claims', [
            'id' => $claim->id,
            'status' => 'approved',
            'active_key' => null,
            'cancellation_reason' => 'Handover could not be confirmed',
        ]);
        $this->assertDatabaseHas('item_status_histories', [
            'item_id' => $item->id,
            'claim_id' => $claim->id,
            'actor_id' => $admin->id,
            'event' => 'claim_cancelled',
            'from_status' => 'approved',
            'to_status' => 'cancelled',
            'reason' => 'Handover could not be confirmed',
        ]);
    }

    public function test_archived_claim_can_be_cancelled_restored_and_reopened_as_separate_actions(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $item = Item::query()->create([
            'user_id' => User::factory()->create()->id,
            'title' => 'Synthetic archived reopen item',
            'category_id' => Category::firstOrCreate(['name' => 'Other'])->id,
            'description' => 'Synthetic archived reopen description',
            'location' => 'Synthetic test location',
            'date_reported' => now()->toDateString(),
            'type' => 'found',
            'status' => 'resolved',
        ]);
        $claimant = User::factory()->create();
        $claim = Claim::query()->create([
            'item_id' => $item->id,
            'user_id' => $claimant->id,
            'proof_description' => 'Synthetic archived reopen proof',
            'contact_info' => 'synthetic test contact',
            'status' => 'approved',
            'active_key' => $item->id.':'.$claimant->id,
        ]);
        $item->delete();

        $this->actingAs($admin)
            ->patch(route('admin.claims.cancel', $claim), ['reason' => 'Handover could not be confirmed'])
            ->assertRedirect();
        $this->assertSoftDeleted('items', ['id' => $item->id]);

        $this->patch(route('admin.items.restore', $item), [])
            ->assertRedirect();
        $this->assertNotSoftDeleted('items', ['id' => $item->id]);
        $this->assertDatabaseHas('items', ['id' => $item->id, 'status' => 'resolved']);

        $this->patch(route('admin.items.reopen', $item), ['reason' => 'Corrected ownership review'])
            ->assertRedirect();
        $this->assertDatabaseHas('items', ['id' => $item->id, 'status' => 'open']);
        $this->assertDatabaseHas('claims', ['id' => $claim->id, 'status' => 'approved']);
    }

    public function test_archived_pending_claim_is_marked_and_has_no_approval_action(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $item = Item::query()->create([
            'user_id' => User::factory()->create()->id,
            'title' => 'Synthetic archived queue item',
            'category_id' => Category::firstOrCreate(['name' => 'Other'])->id,
            'description' => 'Synthetic archived queue description',
            'location' => 'Synthetic test location',
            'date_reported' => now()->toDateString(),
            'type' => 'found',
            'status' => 'open',
        ]);
        $claimant = User::factory()->create();
        Claim::query()->create([
            'item_id' => $item->id,
            'user_id' => $claimant->id,
            'proof_description' => 'Synthetic archived queue proof',
            'contact_info' => 'synthetic test contact',
            'status' => 'pending',
            'active_key' => $item->id.':'.$claimant->id,
        ]);
        $item->delete();

        $this->actingAs($admin)
            ->get(route('admin.claims'))
            ->assertOk()
            ->assertSee('Archived')
            ->assertSee('Reject')
            ->assertDontSee('Approve');
    }

    public function test_dashboard_totals_include_retained_archived_reports_and_label_the_archive_count(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        Item::query()->create([
            'user_id' => User::factory()->create()->id,
            'title' => 'Synthetic active report metric',
            'category_id' => Category::firstOrCreate(['name' => 'Other'])->id,
            'description' => 'Synthetic active report metric description',
            'location' => 'Synthetic test location',
            'date_reported' => now()->toDateString(),
            'type' => 'lost',
            'status' => 'open',
        ]);
        $archivedItem = Item::query()->create([
            'user_id' => User::factory()->create()->id,
            'title' => 'Synthetic archived report metric',
            'category_id' => Category::firstOrCreate(['name' => 'Other'])->id,
            'description' => 'Synthetic archived report metric description',
            'location' => 'Synthetic test location',
            'date_reported' => now()->toDateString(),
            'type' => 'lost',
            'status' => 'resolved',
        ]);
        $archivedItem->delete();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Archived')
            ->assertViewHas('stats', function (array $stats): bool {
                $this->assertSame(2, $stats['total_items']);
                $this->assertSame(1, $stats['resolved_items']);
                $this->assertSame(1, $stats['archived_items']);

                return true;
            });
    }
}
