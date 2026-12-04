<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClaimPrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_listings_hide_reporter_identity_and_claim_details(): void
    {
        $reporter = User::factory()->create(['name' => 'Private Reporter Name']);
        $claimant = User::factory()->create([
            'name' => 'Private Claimant Name',
            'email' => 'private.claimant@example.test',
        ]);
        $lostItem = $this->createItem($reporter, 'lost', 'lost-item-public-title');
        $foundItem = $this->createItem($reporter, 'found', 'found-item-public-title');
        Claim::query()->create([
            'item_id' => $foundItem->id,
            'user_id' => $claimant->id,
            'proof_description' => 'private claim proof material',
            'contact_info' => 'private synthetic contact',
            'status' => 'pending',
            'active_key' => $foundItem->id.':'.$claimant->id,
        ]);

        $this->get('/lost-items')
            ->assertOk()
            ->assertSee('lost-item-public-title')
            ->assertDontSee('Private Reporter Name');

        $this->get('/found-items')
            ->assertOk()
            ->assertSee('found-item-public-title')
            ->assertDontSee('Private Reporter Name')
            ->assertDontSee('Private Claimant Name')
            ->assertDontSee('private.claimant@example.test')
            ->assertDontSee('private claim proof material')
            ->assertDontSee('private synthetic contact');
    }

    public function test_claimant_sees_only_their_own_claim_details(): void
    {
        $reporter = User::factory()->create();
        $firstClaimant = User::factory()->create();
        $secondClaimant = User::factory()->create();
        $item = $this->createItem($reporter, 'found', 'claim-history-item');
        Claim::query()->create([
            'item_id' => $item->id,
            'user_id' => $firstClaimant->id,
            'proof_description' => 'first claimant private proof',
            'contact_info' => 'first claimant synthetic contact',
            'status' => 'rejected',
        ]);
        Claim::query()->create([
            'item_id' => $item->id,
            'user_id' => $secondClaimant->id,
            'proof_description' => 'second claimant private proof',
            'contact_info' => 'second claimant synthetic contact',
            'status' => 'rejected',
        ]);

        $this->actingAs($firstClaimant)
            ->get('/my-claims')
            ->assertOk()
            ->assertSee('first claimant private proof')
            ->assertSee('first claimant synthetic contact')
            ->assertDontSee('second claimant private proof')
            ->assertDontSee('second claimant synthetic contact');
    }

    private function createItem(User $reporter, string $type, string $title): Item
    {
        return Item::query()->create([
            'user_id' => $reporter->id,
            'title' => $title,
            'category_id' => Category::firstOrCreate(['name' => 'Other'])->id,
            'description' => 'Synthetic test item description',
            'location' => 'Synthetic test location',
            'date_reported' => now()->toDateString(),
            'type' => $type,
            'status' => 'open',
        ]);
    }
}
