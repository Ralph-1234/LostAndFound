<?php

namespace Tests\Integration;

use App\Models\Category;
use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use Illuminate\Concurrency\ConcurrencyManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\ClaimConcurrencyWorker;
use Tests\TestCase;

class ClaimConcurrencyTest extends TestCase
{
    /** @var list<int> */
    private array $itemIds = [];

    /** @var list<int> */
    private array $userIds = [];

    protected function tearDown(): void
    {
        if ($this->itemIds !== [] && Schema::hasTable('item_status_histories')) {
            DB::table('item_status_histories')->whereIn('item_id', $this->itemIds)->delete();
        }

        if ($this->itemIds !== [] && Schema::hasTable('claims')) {
            Claim::query()->whereIn('item_id', $this->itemIds)->delete();
            Item::withTrashed()->whereKey($this->itemIds)->forceDelete();
        }

        if ($this->userIds !== [] && Schema::hasTable('users')) {
            User::query()->whereKey($this->userIds)->delete();
        }

        parent::tearDown();
    }

    public function test_competing_approvals_leave_exactly_one_approved_claim(): void
    {
        $this->assertDisposableDatabaseIsConfigured();

        $item = $this->createItem();
        $firstAdmin = $this->createAdmin();
        $secondAdmin = $this->createAdmin();
        $firstClaim = $this->createPendingClaim($item);
        $secondClaim = $this->createPendingClaim($item);
        $firstClaimId = $firstClaim->id;
        $secondClaimId = $secondClaim->id;
        $firstAdminId = $firstAdmin->id;
        $secondAdminId = $secondAdmin->id;

        $results = app(ConcurrencyManager::class)->driver('process')->run([
            static fn (): string => ClaimConcurrencyWorker::decide($firstClaimId, $firstAdminId, 'approved'),
            static fn (): string => ClaimConcurrencyWorker::decide($secondClaimId, $secondAdminId, 'approved'),
        ], 60);

        $this->assertSame(1, count(array_filter($results, static fn (string $result): bool => $result === 'success')));
        $this->assertSame(1, count(array_filter($results, static fn (string $result): bool => $result === 'http:409')));
        $this->assertSame(1, Claim::query()->where('item_id', $item->id)->where('status', 'approved')->whereNull('cancelled_at')->count());
        $this->assertSame(1, Claim::query()->where('item_id', $item->id)->where('status', 'rejected')->count());
        $this->assertDatabaseHas('items', ['id' => $item->id, 'status' => 'claimed']);
        $this->assertDatabaseCount('item_status_histories', 2);
    }

    public function test_concurrent_duplicate_claim_submission_creates_one_active_claim(): void
    {
        $this->assertDisposableDatabaseIsConfigured();

        $item = $this->createItem();
        $claimant = $this->createUser();
        $itemId = $item->id;
        $claimantId = $claimant->id;

        $results = app(ConcurrencyManager::class)->driver('process')->run([
            static fn (): string => ClaimConcurrencyWorker::submit($itemId, $claimantId),
            static fn (): string => ClaimConcurrencyWorker::submit($itemId, $claimantId),
        ], 60);

        $this->assertSame(1, count(array_filter($results, static fn (string $result): bool => $result === 'success')));
        $this->assertSame(1, count(array_filter($results, static fn (string $result): bool => $result === 'validation')));
        $this->assertSame(1, Claim::query()->where('item_id', $item->id)->where('user_id', $claimant->id)->whereNotNull('active_key')->count());
    }

    public function test_concurrent_approval_and_rejection_commit_only_one_decision(): void
    {
        $this->assertDisposableDatabaseIsConfigured();

        $item = $this->createItem();
        $admin = $this->createAdmin();
        $claim = $this->createPendingClaim($item);
        $claimId = $claim->id;
        $adminId = $admin->id;

        $results = app(ConcurrencyManager::class)->driver('process')->run([
            static fn (): string => ClaimConcurrencyWorker::decide($claimId, $adminId, 'approved'),
            static fn (): string => ClaimConcurrencyWorker::decide($claimId, $adminId, 'rejected'),
        ], 60);

        $this->assertSame(1, count(array_filter($results, static fn (string $result): bool => $result === 'success')));
        $this->assertSame(1, count(array_filter($results, static fn (string $result): bool => $result === 'http:409')));
        $this->assertSame(1, Item::withTrashed()->findOrFail($item->id)->statusHistory()->where('claim_id', $claim->id)->count());

        $claim->refresh();
        $item->refresh();
        $this->assertContains($claim->status, ['approved', 'rejected']);
        $this->assertSame($claim->status === 'approved' ? 'claimed' : 'open', $item->status);
    }

    public function test_concurrent_approval_and_archive_follow_a_valid_serial_order(): void
    {
        $this->assertDisposableDatabaseIsConfigured();

        $item = $this->createItem();
        $admin = $this->createAdmin();
        $claim = $this->createPendingClaim($item);
        $itemId = $item->id;
        $claimId = $claim->id;
        $adminId = $admin->id;

        $results = app(ConcurrencyManager::class)->driver('process')->run([
            static fn (): string => ClaimConcurrencyWorker::decide($claimId, $adminId, 'approved'),
            static fn (): string => ClaimConcurrencyWorker::archive($itemId, $adminId),
        ], 60);

        $this->assertSame('success', $results[1]);

        $item = Item::withTrashed()->findOrFail($item->id);
        $claim->refresh();

        if ($results[0] === 'success') {
            $this->assertNotNull($item->deleted_at);
            $approval = $item->statusHistory()->where('claim_id', $claim->id)->where('event', 'claim_approved')->firstOrFail();
            $this->assertTrue($approval->created_at->lessThanOrEqualTo($item->deleted_at));
            $this->assertSame('approved', $claim->status);
        } else {
            $this->assertSame('http:409', $results[0]);
            $this->assertNotNull($item->deleted_at);
            $this->assertSame('pending', $claim->status);
            $this->assertDatabaseCount('item_status_histories', 1);
        }
    }

    private function assertDisposableDatabaseIsConfigured(): void
    {
        if (env('LOSTANDFOUND_CONCURRENCY_TESTS') !== '1') {
            $this->markTestSkipped('Set LOSTANDFOUND_CONCURRENCY_TESTS=1 to run against an explicitly provisioned disposable database.');
        }

        $this->assertSame('testing', app()->environment());
        $this->assertContains(DB::connection()->getDriverName(), ['pgsql', 'mysql']);
        $this->assertStringEndsWith('_test', strtolower(DB::connection()->getDatabaseName()));
        $this->assertTrue(Schema::hasTable('items') && Schema::hasTable('claims') && Schema::hasTable('item_status_histories'));
    }

    private function createItem(): Item
    {
        $reporter = $this->createUser();
        $item = Item::query()->create([
            'user_id' => $reporter->id,
            'title' => 'Synthetic concurrency item',
            'category_id' => Category::firstOrCreate(['name' => 'Other'])->id,
            'description' => 'Synthetic test item description',
            'location' => 'Synthetic test location',
            'date_reported' => now()->toDateString(),
            'type' => 'found',
            'status' => 'open',
        ]);
        $this->itemIds[] = $item->id;

        return $item;
    }

    private function createAdmin(): User
    {
        $admin = $this->createUser();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    private function createUser(): User
    {
        $user = User::factory()->create();
        $this->userIds[] = $user->id;

        return $user;
    }

    private function createPendingClaim(Item $item): Claim
    {
        $claimant = $this->createUser();

        return Claim::query()->create([
            'item_id' => $item->id,
            'user_id' => $claimant->id,
            'proof_description' => 'Synthetic concurrency proof',
            'contact_info' => 'synthetic test contact',
            'status' => 'pending',
            'active_key' => $item->id.':'.$claimant->id,
        ]);
    }
}
