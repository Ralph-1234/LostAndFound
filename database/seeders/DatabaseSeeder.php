<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Claim;
use App\Models\Item;
use App\Models\Tag;
use App\Models\User;
use Database\Factories\TagFactory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * The password shared by every demo account.
     */
    private const DEMO_PASSWORD = 'password';

    /**
     * Seed the application's database with realistic demo data.
     *
     * Creates the two documented demo accounts, a pool of reporters, a mix of
     * lost and found reports, and claims in each decision state. Claims are
     * spread one per item so the active-claim unique index is never violated.
     */
    public function run(): void
    {
        foreach (config('items.categories') as $categoryName) {
            Category::firstOrCreate(
                ['name' => $categoryName],
                ['office_location' => 'Security Office (UB GYM)'],
            );
        }

        $admin = User::factory()->admin()->create([
            'name' => 'Campus Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make(self::DEMO_PASSWORD),
        ]);

        $demoUser = User::factory()->create([
            'name' => 'Demo Student',
            'email' => 'user@example.com',
            'password' => Hash::make(self::DEMO_PASSWORD),
        ]);

        $reporters = User::factory()->count(10)->create([
            'password' => Hash::make(self::DEMO_PASSWORD),
        ]);

        $allUsers = $reporters->concat([$demoUser, $admin]);

        $foundItems = Item::factory()
            ->count(12)
            ->found()
            ->sequence(fn ($sequence) => ['user_id' => $allUsers[$sequence->index % $allUsers->count()]->id])
            ->create();

        Item::factory()
            ->count(8)
            ->lost()
            ->sequence(fn ($sequence) => ['user_id' => $allUsers[$sequence->index % $allUsers->count()]->id])
            ->create();

        $this->seedTags($foundItems, $allUsers);
        $this->seedClaims($foundItems, $allUsers, $admin);
    }

    /**
     * Create the tag list and attach a couple of tags to each found item.
     *
     * The pivot carries the note for that tag on that item, and whether it is
     * the main distinguishing feature, so the listings have real pivot data.
     *
     * @param  Collection<int, Item>  $items
     * @param  Collection<int, User>  $users
     */
    private function seedTags(Collection $items, Collection $users): void
    {
        $tags = collect(TagFactory::NAMES)
            ->map(fn (string $name): Tag => Tag::firstOrCreate(['name' => $name]))
            ->values();

        $notes = [
            'Clearly visible on the front.',
            'Noted at the desk when it was handed in.',
            'Mentioned by the person who turned it in.',
            'Still obvious after cleaning.',
            'Confirmed against the photo on file.',
        ];

        foreach ($items as $index => $item) {
            $first = $tags[$index % $tags->count()];
            $second = $tags[($index + 3) % $tags->count()];
            $item->tags()->syncWithoutDetaching([
                $first->id => ['tag_note' => $notes[$index % count($notes)], 'is_primary' => true],
                $second->id => ['tag_note' => $notes[($index + 2) % count($notes)], 'is_primary' => false],
            ]);
        }
    }

    /**
     * Create one claim per found item, cycling through the decision states.
     *
     * Each claimant is someone other than the reporter, matching the rule the
     * application enforces, and an approved claim also moves its item to the
     * claimed status so the listings stay consistent.
     *
     * @param  Collection<int, Item>  $foundItems
     * @param  Collection<int, User>  $users
     */
    private function seedClaims(Collection $foundItems, Collection $users, User $admin): void
    {
        $states = ['pending', 'pending', 'approved', 'rejected', 'pending', 'approved', 'rejected', 'pending', 'pending', 'rejected', 'pending', 'approved'];

        foreach ($foundItems as $index => $item) {
            $candidates = $users->reject(fn (User $candidate): bool => $candidate->id === $item->user_id)->values();
            $claimant = $candidates[$index % $candidates->count()];

            $status = $states[$index % count($states)];

            $claim = Claim::factory()->create([
                'item_id' => $item->id,
                'user_id' => $claimant->id,
                'status' => $status,
                'contact_info' => $claimant->email,
                'decision_reason' => $status === 'rejected'
                    ? 'The proof provided did not match the item record.'
                    : null,
            ]);

            if ($status === 'approved') {
                $item->update(['status' => 'claimed']);

                $item->statusHistory()->create([
                    'claim_id' => $claim->id,
                    'actor_id' => $admin->id,
                    'event' => 'claim_approved',
                    'from_status' => 'open',
                    'to_status' => 'claimed',
                    'reason' => 'Ownership verified at the Student Affairs desk.',
                ]);
            }
        }
    }
}
