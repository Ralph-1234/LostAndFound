<?php

namespace Database\Factories;

use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Claim>
 */
class ClaimFactory extends Factory
{
    /**
     * Plausible ownership evidence, as a claimant would describe it.
     *
     * @var list<string>
     */
    private const PROOFS = [
        'The case has a small chip on the bottom right corner and my initials written inside the battery cover.',
        'I have the original receipt from the campus bookstore, dated two weeks before I lost it.',
        'My name and section are written on the first page, and page 40 has a coffee stain.',
        'The front pocket holds a spare dorm key and a bus card registered under my student number.',
        'There is a red keychain with a small bell attached, and one key has blue tape on it.',
        'The left sleeve has a stitched repair near the cuff where it tore during intramurals.',
        'The lid has a dent from being dropped in the gym, and there is a sticker of our department logo.',
        'My prescription details are on the inside of the right arm, and the lenses have an anti-glare coating.',
        'The strap was replaced last year, so it does not match the original color of the band.',
        'I can unlock it and show the photos, and the lock screen has my name on it.',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'item_id' => Item::factory(),
            'user_id' => User::factory(),
            'proof_description' => fake()->randomElement(self::PROOFS),
            'contact_info' => fake()->safeEmail(),
            'status' => 'pending',
            'active_key' => null,
        ];
    }

    /**
     * Keep active_key consistent with the claim invariant.
     *
     * A claim that is still in play holds "{item_id}:{user_id}", which the unique
     * index uses to stop one user filing two active claims on the same item. A
     * resolved claim releases the key by setting it back to null.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Claim $claim): void {
            $isActive = in_array($claim->status, ['pending', 'approved'], true);
            $expected = $isActive ? $claim->item_id.':'.$claim->user_id : null;

            if ($claim->active_key !== $expected) {
                $claim->forceFill(['active_key' => $expected])->save();
            }
        });
    }

    /**
     * A claim still awaiting an administrator decision.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => 'pending']);
    }

    /**
     * A claim an administrator approved.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => 'approved']);
    }

    /**
     * A claim an administrator turned down.
     */
    public function rejected(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'rejected',
            'decision_reason' => 'The proof provided did not match the item record.',
        ]);
    }
}
