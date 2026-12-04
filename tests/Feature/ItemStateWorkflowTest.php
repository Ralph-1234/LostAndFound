<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ItemStateWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_open_found_item_cannot_be_resolved_without_claim_approval(): void
    {
        $admin = $this->createAdmin();
        $item = $this->createItem(User::factory()->create(), 'found', 'open');

        $this->actingAs($admin)
            ->patch(route('items.status', $item), ['status' => 'resolved'])
            ->assertForbidden();

        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'status' => 'open',
        ]);
    }

    public function test_lost_item_reporter_can_mark_their_open_item_recovered(): void
    {
        $reporter = User::factory()->create();
        $item = $this->createItem($reporter, 'lost', 'open');

        $this->actingAs($reporter)
            ->patch(route('items.status', $item), ['status' => 'resolved'])
            ->assertRedirect();

        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'status' => 'resolved',
        ]);
    }

    public function test_admin_can_confirm_handover_for_a_claimed_found_item(): void
    {
        $admin = $this->createAdmin();
        $claimant = User::factory()->create();
        $item = $this->createItem(User::factory()->create(), 'found', 'claimed');
        $claim = $this->createApprovedClaim($claimant, $item);

        $this->actingAs($admin)
            ->patch(route('items.status', $item), ['status' => 'resolved'])
            ->assertRedirect();

        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'status' => 'resolved',
        ]);
        $this->assertDatabaseHas('item_status_histories', [
            'item_id' => $item->id,
            'claim_id' => null,
            'event' => 'item_resolved',
            'from_status' => 'claimed',
            'to_status' => 'resolved',
        ]);
        $this->assertDatabaseHas('claims', [
            'id' => $claim->id,
            'status' => 'approved',
        ]);
    }

    public function test_admin_cannot_reopen_item_while_approved_claim_is_active(): void
    {
        $admin = $this->createAdmin();
        $item = $this->createItem(User::factory()->create(), 'found', 'resolved');
        $this->createApprovedClaim(User::factory()->create(), $item);

        $this->actingAs($admin)
            ->patch(route('admin.items.reopen', $item), ['reason' => 'Correction requested'])
            ->assertConflict();

        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'status' => 'resolved',
        ]);
    }

    public function test_admin_can_cancel_approval_then_reopen_without_rewriting_claim_history(): void
    {
        $admin = $this->createAdmin();
        $item = $this->createItem(User::factory()->create(), 'found', 'resolved');
        $claim = $this->createApprovedClaim(User::factory()->create(), $item);

        $this->actingAs($admin)
            ->patch(route('admin.claims.cancel', $claim), ['reason' => 'Handover did not happen'])
            ->assertRedirect();

        $this->patch(route('admin.items.reopen', $item), ['reason' => 'Corrected verification'])
            ->assertRedirect();

        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'status' => 'open',
        ]);
        $this->assertDatabaseHas('claims', [
            'id' => $claim->id,
            'status' => 'approved',
            'cancellation_reason' => 'Handover did not happen',
        ]);
        $this->assertDatabaseHas('item_status_histories', [
            'item_id' => $item->id,
            'claim_id' => $claim->id,
            'event' => 'claim_cancelled',
            'reason' => 'Handover did not happen',
        ]);
        $this->assertDatabaseHas('item_status_histories', [
            'item_id' => $item->id,
            'event' => 'item_reopened',
            'reason' => 'Corrected verification',
        ]);
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    private function createItem(User $reporter, string $type, string $status): Item
    {
        return Item::query()->create([
            'user_id' => $reporter->id,
            'title' => 'Synthetic item',
            'category_id' => Category::firstOrCreate(['name' => 'Other'])->id,
            'description' => 'Synthetic test item description',
            'location' => 'Synthetic test location',
            'date_reported' => now()->toDateString(),
            'type' => $type,
            'status' => $status,
        ]);
    }

    private function createApprovedClaim(User $claimant, Item $item): Claim
    {
        return Claim::query()->create([
            'item_id' => $item->id,
            'user_id' => $claimant->id,
            'proof_description' => 'Synthetic proof description',
            'contact_info' => 'synthetic test contact',
            'status' => 'approved',
            'active_key' => $item->id.':'.$claimant->id,
        ]);
    }
}
