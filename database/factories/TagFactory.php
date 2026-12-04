<?php

namespace Database\Factories;

use App\Models\Tag;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tag>
 */
class TagFactory extends Factory
{
    /**
     * Descriptors a desk officer would attach to a report.
     *
     * @var list<string>
     */
    public const NAMES = [
        'Black',
        'Blue',
        'Red',
        'Has a sticker',
        'Has a name written on it',
        'Scratched',
        'Dented',
        'Missing a part',
        'In a case',
        'Looks new',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->words(2, true)),
        ];
    }

    /**
     * A tag with the given name.
     */
    public function named(string $name): static
    {
        return $this->state(fn (array $attributes): array => ['name' => $name]);
    }
}
