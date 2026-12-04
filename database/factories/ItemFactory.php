<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    /**
     * Representative campus items, grouped by the categories in config/items.php.
     *
     * @var array<string, list<string>>
     */
    private const TITLES_BY_CATEGORY = [
        'Electronics' => ['Black Casio Scientific Calculator', 'White Wireless Earbuds Case', 'Silver Laptop Charger', 'Blue Power Bank'],
        'ID/Cards' => ['University ID Card', 'Library Borrower Card', 'Student Jeepney Pass'],
        'Books' => ['Intro to Programming Textbook', 'Spiral Notebook with Notes', 'Accounting Reviewer'],
        'Bags' => ['Navy Blue Backpack', 'Black Drawstring Bag', 'Grey Laptop Sleeve'],
        'Keys' => ['Dorm Key with Red Lanyard', 'Motorcycle Key', 'Padlock Key Set'],
        'Clothing' => ['Maroon University Jacket', 'Black Umbrella', 'White PE Shirt'],
        'Other' => ['Stainless Water Tumbler', 'Prescription Eyeglasses', 'Silver Wristwatch'],
    ];

    /**
     * Campus locations used for demo reports.
     *
     * @var list<string>
     */
    private const LOCATIONS = [
        'Main Library 2nd Floor',
        'Engineering Building Lobby',
        'University Canteen',
        'Gymnasium Bleachers',
        'Science Laboratory 3',
        'Covered Court',
        'Registrar Office Hallway',
        'Student Center',
    ];

    /**
     * Neutral descriptions that mention no personal information.
     *
     * @var list<string>
     */
    private const DESCRIPTIONS = [
        'Left on a desk near the window after the afternoon class. Has visible scratches on one side.',
        'Found on a bench during the lunch break and handed to the office the same day.',
        'Dark colored with a worn edge along the top. No name written anywhere on it.',
        'Picked up near the stairwell in the morning. Looks fairly new apart from one dent.',
        'Has a small sticker on the back and a faded logo on the front.',
        'Slightly damaged on one corner, otherwise in good condition.',
        'Was sitting beside the water station for most of the afternoon before being turned in.',
        'Plain design with no distinguishing marks apart from a scuff near the base.',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $category = fake()->randomElement(array_keys(self::TITLES_BY_CATEGORY));

        return [
            'user_id' => User::factory(),
            'category_id' => fn (): int => Category::firstOrCreate(['name' => $category])->id,
            'category' => $category,
            'title' => fake()->randomElement(self::TITLES_BY_CATEGORY[$category]),
            'description' => fake()->randomElement(self::DESCRIPTIONS),
            'location' => fake()->randomElement(self::LOCATIONS),
            'date_reported' => fake()->dateTimeBetween('-60 days', 'now')->format('Y-m-d'),
            'type' => fake()->randomElement(['lost', 'found']),
            'status' => 'open',
            'image_path' => null,
        ];
    }

    /**
     * An item someone reported losing.
     */
    public function lost(): static
    {
        return $this->state(fn (array $attributes): array => ['type' => 'lost']);
    }

    /**
     * An item someone handed in after finding it.
     */
    public function found(): static
    {
        return $this->state(fn (array $attributes): array => ['type' => 'found']);
    }

    /**
     * An item with an approved claim awaiting handover.
     */
    public function claimed(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => 'claimed']);
    }

    /**
     * An item already returned to its owner.
     */
    public function resolved(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => 'resolved']);
    }
}
