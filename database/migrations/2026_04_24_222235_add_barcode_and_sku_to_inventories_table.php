<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('inventories', function (Blueprint $table) {
            $table->string('barcode')->nullable()->after('name');
            $table->string('sku')->nullable()->after('barcode');

            // Add indexes for fast searching
            $table->index('barcode');
            $table->index('sku');
        });

        // Populate existing data from items table
        // Non-variant items: get from items.barcode and items.sku
        // PostgreSQL spells the multi-table update UPDATE ... FROM, and the SET
        // targets are bare column names rather than table-qualified ones.
        DB::statement("
            UPDATE inventories
            SET barcode = items.barcode,
                sku = items.sku
            FROM items
            WHERE items.inventory_id = inventories.id
              AND items.inventory_id IS NOT NULL
        ");

        // Variant items: get from items.variant_option_json
        // Compared as text: PostgreSQL's json type has no equality operator.
        $items = DB::table('items')
            ->whereNotNull('variant_option_json')
            ->whereRaw("variant_option_json::text <> '[]'")
            ->get(['id', 'variant_option_json']);

        foreach ($items as $item) {
            $variants = json_decode($item->variant_option_json, true) ?? [];
            foreach ($variants as $variant) {
                if (!empty($variant['inventory_id'])) {
                    DB::table('inventories')
                        ->where('id', $variant['inventory_id'])
                        ->update([
                            'barcode' => $variant['barcode'] ?? null,
                            'sku' => $variant['sku'] ?? null,
                        ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventories', function (Blueprint $table) {
            $table->dropIndex(['barcode']);
            $table->dropIndex(['sku']);
            $table->dropColumn(['barcode', 'sku']);
        });
    }
};
