<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Campus Admin',
            'email' => 'admin@university.edu',
            'password' => 'password123',
        ]);
        $admin->is_admin = true;
        $admin->save();

        foreach (['Electronics', 'ID/Cards', 'Books', 'Bags', 'Keys', 'Clothing', 'Other'] as $name) {
            Category::create([
                'name' => $name,
                'office_location' => 'Security Office (UB GYM)',
            ]);
        }

        foreach (['Urgent', 'Fragile', 'Has Sticker', 'Black', 'Blue', 'Valuable'] as $tagName) {
            Tag::create(['name' => $tagName]);
        }
    }
}
