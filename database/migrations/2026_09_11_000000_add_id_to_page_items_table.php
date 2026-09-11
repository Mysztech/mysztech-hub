<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * PageItem is a ULID model, but its original table migration omitted id.
     */
    public function up(): void
    {
        if (Schema::hasColumn('page_items', 'id')) {
            return;
        }

        Schema::table('page_items', function (Blueprint $table) {
            $table->ulid('id')->nullable()->first();
        });

        // Assign IDs to rows that were created before the column existed.
        $rows = DB::table('page_items')
            ->select([
                'page_id',
                'page_itemable_id',
                'page_itemable_type',
                'sort',
                'created_at',
                'updated_at',
            ])
            ->whereNull('id')
            ->get();

        foreach ($rows as $row) {
            DB::statement(
                'UPDATE `page_items` SET `id` = ? WHERE `id` IS NULL
                    AND `page_id` = ?
                    AND `page_itemable_id` = ?
                    AND `page_itemable_type` = ?
                    AND `sort` = ?
                    AND (`created_at` <=> ?)
                    AND (`updated_at` <=> ?)
                    LIMIT 1',
                [
                    (string) Str::ulid(),
                    $row->page_id,
                    $row->page_itemable_id,
                    $row->page_itemable_type,
                    $row->sort,
                    $row->created_at,
                    $row->updated_at,
                ],
            );
        }

        Schema::table('page_items', function (Blueprint $table) {
            $table->ulid('id')->nullable(false)->change();
            $table->primary('id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('page_items', 'id')) {
            return;
        }

        Schema::table('page_items', function (Blueprint $table) {
            $table->dropPrimary(['id']);
            $table->dropColumn('id');
        });
    }
};
