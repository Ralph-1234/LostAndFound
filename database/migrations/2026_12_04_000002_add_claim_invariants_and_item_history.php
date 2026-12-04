<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicateActiveClaims = DB::table('claims')
            ->select('item_id', 'user_id')
            ->whereIn('status', ['pending', 'approved'])
            ->groupBy('item_id', 'user_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        $multipleApprovedClaims = DB::table('claims')
            ->select('item_id')
            ->where('status', 'approved')
            ->groupBy('item_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicateActiveClaims || $multipleApprovedClaims) {
            throw new RuntimeException(
                'Resolve duplicate active claims and multiple approved claims before applying the claim invariant migration.'
            );
        }

        Schema::table('claims', function (Blueprint $table): void {
            $table->string('active_key')->nullable()->unique();
            $table->text('decision_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancellation_reason')->nullable();
        });

        DB::table('claims')
            ->whereIn('status', ['pending', 'approved'])
            ->orderBy('id')
            ->get(['id', 'item_id', 'user_id'])
            ->each(function (object $claim): void {
                DB::table('claims')
                    ->where('id', $claim->id)
                    ->update(['active_key' => $claim->item_id.':'.$claim->user_id]);
            });

        Schema::create('item_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('claim_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event');
            $table->string('from_status')->nullable();
            $table->string('to_status')->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();
            $table->index(['item_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_status_histories');

        Schema::table('claims', function (Blueprint $table): void {
            $table->dropForeign(['cancelled_by']);
            $table->dropUnique(['active_key']);
            $table->dropColumn([
                'active_key',
                'decision_reason',
                'cancelled_at',
                'cancelled_by',
                'cancellation_reason',
            ]);
        });
    }
};
