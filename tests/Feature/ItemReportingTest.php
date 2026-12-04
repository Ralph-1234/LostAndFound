<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ItemReportingTest extends TestCase
{
    use RefreshDatabase;

    public static function allowedCategories(): array
    {
        return [
            'electronics' => ['Electronics'],
            'ids and cards' => ['ID/Cards'],
            'books' => ['Books'],
            'bags' => ['Bags'],
            'keys' => ['Keys'],
            'clothing' => ['Clothing'],
            'other' => ['Other'],
        ];
    }

    #[DataProvider('allowedCategories')]
    public function test_report_accepts_each_canonical_category(string $category): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('items.store'), $this->reportDetails($category))
            ->assertRedirect(route('items.show', Item::query()->latest('id')->firstOrFail()));

        $this->assertDatabaseHas('items', [
            'user_id' => $user->id,
            'category_id' => Category::where('name', $category)->value('id'),
            'type' => 'lost',
            'status' => 'open',
        ]);
    }

    public function test_report_rejects_noncanonical_category(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('items.store'), $this->reportDetails('Electrical Equipment'))
            ->assertSessionHasErrors('category_id');

        $this->assertDatabaseCount('items', 0);
    }

    public function test_report_form_restores_ordinary_input_and_shows_field_error(): void
    {
        $user = User::factory()->create();
        $details = $this->reportDetails('Not a category');
        $details['type'] = 'found';
        $details['title'] = 'Synthetic old title';
        $details['location'] = 'Synthetic old location';
        $details['description'] = 'Synthetic old description';

        $this->from(route('items.create'))
            ->actingAs($user)
            ->post(route('items.store'), $details)
            ->assertRedirect(route('items.create'));

        $this->get(route('items.create'))
            ->assertOk()
            ->assertSee('value="Synthetic old title"', false)
            ->assertSee('value="Synthetic old location"', false)
            ->assertSee('Synthetic old description')
            ->assertSee('<option value="found" selected>', false)
            ->assertSee('The selected category id is invalid.');
    }

    public function test_uploaded_image_is_reencoded_with_a_generated_name(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $details = $this->reportDetails('Other');
        $details['image'] = UploadedFile::fake()->image('personal-photo.png', 24, 24);

        $this->actingAs($user)
            ->post(route('items.store'), $details)
            ->assertRedirect(route('items.show', Item::query()->latest('id')->firstOrFail()));

        $item = Item::query()->firstOrFail();

        $this->assertMatchesRegularExpression('/^items\/[0-9a-f-]+\.png$/', $item->image_path);
        Storage::disk('public')->assertExists($item->image_path);
    }

    /** @return array{title: string, type: string, category_id: int, location: string, date_reported: string, description: string} */
    private function reportDetails(string $category): array
    {
        return [
            'title' => 'Synthetic reported item',
            'type' => 'lost',
            'category_id' => in_array($category, config('items.categories'), true)
                ? Category::firstOrCreate(['name' => $category], ['office_location' => 'Security Office (UB GYM)'])->id
                : 9999,
            'location' => 'Synthetic test location',
            'date_reported' => now()->toDateString(),
            'description' => 'Synthetic test item description',
        ];
    }
}
