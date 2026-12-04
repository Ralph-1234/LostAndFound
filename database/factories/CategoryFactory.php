<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->word()),
        ];
    }

    /**
     * A category with the given name.
     *
     * The canonical names live in config/items.php and are created by the
     * seeder, so tests that need a specific one ask for it here.
     */
    public function named(string $name): static
    {
        return $this->state(fn (array $attributes): array => ['name' => $name]);
    }
}
