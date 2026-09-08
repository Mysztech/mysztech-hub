<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `item_modifier` is the pivot behind Item::modifiers() / Modifier::items()
 * (`belongsToMany(..., 'item_modifier')`), so it needs `item_id` — but
 * 2024_05_21_091637_create_item_modifier_table.php only created `modifier_id`,
 * and 2026_09_07_000000_add_missing_foreign_key_indexes.php only indexed
 * `modifier_id`. The column was added to production MySQL by hand and never
 * captured, so a fresh schema is missing it and the data copy fails with
 * "column item_id of relation item_modifier does not exist".
 *
 * Nullable to guarantee the historical copy cannot be blocked by a stray NULL;
 * tighten to NOT NULL in a follow-up once the data is confirmed complete.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('item_modifier', 'item_id')) {
            return;
        }

        Schema::table('item_modifier', function (Blueprint $table) {
            $table->foreignUlid('item_id')->nullable()->constrained('items')->onDelete('cascade')->onUpdate('cascade');
            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::table('item_modifier', function (Blueprint $table) {
            $table->dropForeign(['item_id']);
            $table->dropIndex(['item_id']);
            $table->dropColumn('item_id');
        });
    }
};
