<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Repair the item_modifier pivot. Its original migration omitted item_id,
     * while the application relationship has always used this table.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('item_modifier', 'item_id')) {
            Schema::table('item_modifier', function (Blueprint $table) {
                $table->foreignUlid('item_id')->nullable()->after('modifier_id');
                $table->foreign('item_id')
                    ->references('id')
                    ->on('items')
                    ->cascadeOnUpdate();
            });
        }

        // Older installations may have the actual links in modifier_item,
        // a duplicate pivot table created by the original schema.
        if (Schema::hasTable('modifier_item')) {
            DB::table('modifier_item')
                ->orderBy('modifier_id')
                ->each(function (object $link): void {
                    $exists = DB::table('item_modifier')
                        ->where('item_id', $link->item_id)
                        ->where('modifier_id', $link->modifier_id)
                        ->exists();

                    if (! $exists) {
                        DB::table('item_modifier')->insert([
                            'item_id' => $link->item_id,
                            'modifier_id' => $link->modifier_id,
                            'required_num' => null,
                            'created_at' => $link->created_at,
                            'updated_at' => $link->updated_at,
                        ]);
                    }
                });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('item_modifier', 'item_id')) {
            Schema::table('item_modifier', function (Blueprint $table) {
                $table->dropForeign(['item_id']);
                $table->dropColumn('item_id');
            });
        }
    }
};
