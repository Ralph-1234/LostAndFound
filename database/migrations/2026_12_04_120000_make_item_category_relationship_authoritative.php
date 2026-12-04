<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Preserve every existing category value by ensuring it has a lookup row
        // before replacing the duplicated string with its foreign key.
        foreach (DB::table('items')->select('id', 'category')->orderBy('id')->get() as $item) {
            if ($item->category === null || $item->category === '') {
                throw new RuntimeException("Item {$item->id} has no category to migrate.");
            }

            $categoryId = DB::table('categories')->where('name', $item->category)->value('id');

            if ($categoryId === null) {
                $categoryId = DB::table('categories')->insertGetId([
                    'name' => $item->category,
                    'office_location' => 'Security Office (UB GYM)',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('items')->where('id', $item->id)->update(['category_id' => $categoryId]);
        }

        Schema::table('items', function (Blueprint $table): void {
            $table->dropForeign(['category_id']);
            $table->dropColumn('category');
            $table->unsignedBigInteger('category_id')->nullable(false)->change();
            $table->foreign('category_id')->references('id')->on('categories')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->dropForeign(['category_id']);
            $table->string('category')->nullable()->after('title');
            $table->unsignedBigInteger('category_id')->nullable()->change();
            $table->foreign('category_id')->references('id')->on('categories')->nullOnDelete();
        });

        DB::table('items')
            ->join('categories', 'items.category_id', '=', 'categories.id')
            ->update(['items.category' => DB::raw('categories.name')]);
    }
};
