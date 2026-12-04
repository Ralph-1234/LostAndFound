<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClaimWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_eligible_user_can_submit_one_pending_claim(): void
    {
        $reporter = User::factory()->create();
        $claimant = User::factory()->create();
        $item = $this->createItem($reporter);

        $this->actingAs($claimant)
            ->post(route('claims.store', $item), $this->claimDetails())
            ->assertRedirect();

        $this->assertDatabaseHas('claims', [
            'item_id' => $item->id,
            'user_id' => $claimant->id,
            'status' => 'pending',
        ]);
    }

    public function test_guest_cannot_submit_a_claim(): void
    {
        $item = $this->createItem(User::factory()->create());

        $this->post(route('claims.store', $item), $this->claimDetails())
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('claims', 0);
    }

    public function test_reporter_cannot_claim_their_own_found_item(): void
    {
        $reporter = User::factory()->create();
        $item = $this->createItem($reporter);

        $this->actingAs($reporter)
            ->post(route('claims.store', $item), $this->claimDetails())
            ->assertForbidden();

        $this->assertDatabaseCount('claims', 0);
    }

    public function test_administrator_cannot_submit_a_claim(): void
    {
        $reporter = User::factory()->create();
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $item = $this->createItem($reporter);

        $this->actingAs($admin)
            ->post(route('claims.store', $item), $this->claimDetails())
            ->assertForbidden();

        $this->assertDatabaseCount('claims', 0);
    }

    public function test_lost_item_cannot_be_claimed(): void
    {
        $reporter = User::factory()->create();
        $claimant = User::factory()->create();
        $item = $this->createItem($reporter, 'lost');

        $this->actingAs($claimant)
            ->post(route('claims.store', $item), $this->claimDetails())
            ->assertForbidden();

        $this->assertDatabaseCount('claims', 0);
    }

    public function test_non_open_item_cannot_be_claimed(): void
    {
        $reporter = User::factory()->create();
        $claimant = User::factory()->create();
        $item = $this->createItem($reporter, 'found', 'claimed');

        $this->actingAs($claimant)
            ->post(route('claims.store', $item), $this->claimDetails())
            ->assertForbidden();

        $this->assertDatabaseCount('claims', 0);
    }

    public function test_ordinary_user_cannot_approve_a_claim(): void
    {
        $reporter = User::factory()->create();
        $claimant = User::factory()->create();
        $otherUser = User::factory()->create();
        $item = $this->createItem($reporter);
        $claim = $this->submitClaim($claimant, $item);

        $this->actingAs($otherUser)
            ->patch(route('admin.claims.update', $claim), ['status' => 'approved'])
            ->assertForbidden();

        $this->assertDatabaseHas('claims', [
            'id' => $claim->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'status' => 'open',
        ]);
    }

    public function test_user_cannot_submit_a_second_active_claim_for_an_item(): void
    {
        $reporter = User::factory()->create();
        $claimant = User::factory()->create();
        $item = $this->createItem($reporter);
        $this->submitClaim($claimant, $item);

        $this->actingAs($claimant)
            ->post(route('claims.store', $item), $this->claimDetails())
            ->assertSessionHasErrors('claim');

        $this->assertDatabaseCount('claims', 1);
    }

    public function test_claim_field_error_is_scoped_to_its_item_without_flashing_private_contact_data(): void
    {
        $reporter = User::factory()->create();
        $claimant = User::factory()->create();
        $item = $this->createItem($reporter);
        $otherItem = $this->createItem($reporter);
        $privateContact = 'private-contact-must-not-render-'.str_repeat('x', 250);

        $this->from(route('items.found'))
            ->actingAs($claimant)
            ->post(route('claims.store', $item), [
                'proof_description' => 'Distinctive mark on the side',
                'contact_info' => $privateContact,
            ])
            ->assertRedirect(route('items.found').'#claim-form-'.$item->id);

        $response = $this->get(route('items.found'))
            ->assertOk()
            ->assertSee('contact-info-error-'.$item->id, false)
            ->assertDontSee('contact-info-error-'.$otherItem->id, false)
            ->assertDontSee($privateContact, false);

        $this->assertSame(2, substr_count($response->getContent(), 'must not be greater than 255 characters'));
        $this->assertSame(1, substr_count($response->getContent(), 'id="contact-info-error-'.$item->id.'"'));
        $this->assertStringNotContainsString('value="'.$privateContact.'"', $response->getContent());
    }

    public function test_rejected_claimant_can_resubmit_without_erasing_history(): void
    {
        $reporter = User::factory()->create();
        $claimant = User::factory()->create();
        $item = $this->createItem($reporter);
        Claim::query()->create([
            'item_id' => $item->id,
            'user_id' => $claimant->id,
            'proof_description' => 'First proof description',
            'contact_info' => 'test contact 01',
            'status' => 'rejected',
        ]);

        $this->actingAs($claimant)
            ->post(route('claims.store', $item), $this->claimDetails())
            ->assertRedirect();

        $this->assertDatabaseCount('claims', 2);
        $this->assertDatabaseHas('claims', [
            'item_id' => $item->id,
            'user_id' => $claimant->id,
            'status' => 'rejected',
        ]);
        $this->assertDatabaseHas('claims', [
            'item_id' => $item->id,
            'user_id' => $claimant->id,
            'status' => 'pending',
        ]);
    }

    public function test_approval_claims_item_and_rejects_only_pending_siblings(): void
    {
        $reporter = User::factory()->create();
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $firstClaimant = User::factory()->create();
        $secondClaimant = User::factory()->create();
        $item = $this->createItem($reporter);
        $approved = $this->submitClaim($firstClaimant, $item);
        $sibling = $this->submitClaim($secondClaimant, $item);
        $previouslyRejected = Claim::query()->create([
            'item_id' => $item->id,
            'user_id' => User::factory()->create()->id,
            'proof_description' => 'Historical proof description',
            'contact_info' => 'test contact 02',
            'status' => 'rejected',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.claims.update', $approved), [
                'status' => 'approved',
                'decision_reason' => 'Ownership proof verified',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'status' => 'claimed',
        ]);
        $this->assertDatabaseHas('claims', [
            'id' => $approved->id,
            'status' => 'approved',
            'decision_reason' => 'Ownership proof verified',
        ]);
        $this->assertDatabaseHas('claims', [
            'id' => $sibling->id,
            'status' => 'rejected',
            'decision_reason' => 'Another claim was approved.',
        ]);
        $this->assertDatabaseHas('item_status_histories', [
            'item_id' => $item->id,
            'claim_id' => $approved->id,
            'actor_id' => $admin->id,
            'event' => 'claim_approved',
            'from_status' => 'pending',
            'to_status' => 'approved',
            'reason' => 'Ownership proof verified',
        ]);
        $this->assertDatabaseHas('item_status_histories', [
            'item_id' => $item->id,
            'claim_id' => $sibling->id,
            'actor_id' => $admin->id,
            'event' => 'claim_auto_rejected',
            'from_status' => 'pending',
            'to_status' => 'rejected',
            'reason' => 'Another claim was approved.',
        ]);
        $this->assertDatabaseMissing('item_status_histories', [
            'claim_id' => $previouslyRejected->id,
        ]);
        $this->assertDatabaseCount('item_status_histories', 2);
        $this->assertDatabaseHas('claims', [
            'id' => $previouslyRejected->id,
            'status' => 'rejected',
        ]);
    }

    /** @return array{proof_description: string, contact_info: string} */
    private function claimDetails(): array
    {
        return [
            'proof_description' => 'Distinctive mark on the side',
            'contact_info' => 'synthetic test contact',
        ];
    }

    private function createItem(User $reporter, string $type = 'found', string $status = 'open'): Item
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

    private function submitClaim(User $claimant, Item $item): Claim
    {
        return Claim::query()->create([
            'item_id' => $item->id,
            'user_id' => $claimant->id,
            'proof_description' => 'Another distinctive mark',
            'contact_info' => 'synthetic test contact',
            'status' => 'pending',
            'active_key' => $item->id.':'.$claimant->id,
        ]);
    }
}
