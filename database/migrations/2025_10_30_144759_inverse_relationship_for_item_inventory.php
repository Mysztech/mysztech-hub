<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add inventory_id to items table

        Schema::table('items', function (Blueprint $table) {
            $table->foreignUlid('inventory_id')->nullable()->constrained('inventories')->nullOnDelete();
        });

        // Remove columns from inventories table
        Schema::table('inventories', function (Blueprint $table) {
            // Drop foreign key constraints first (they may protect the unique constraint)
            $table->dropForeign('inventories_outlet_id_foreign');
            $table->dropForeign('inventories_company_id_foreign');
            $table->dropForeign('inventories_created_by_id_foreign');
            $table->dropForeign('inventories_item_id_foreign');
            $table->dropForeign('inventories_variant_id_foreign');
            $table->dropForeign('inventories_default_supplier_id_foreign');

            // Drop unique constraint
            $table->dropUnique('inventories_unique_location_item');

            // Drop columns
            $table->dropColumn([
                'incoming_quantity',
                'available_quantity',
                'committed_quantity',
                'low_stock_notified_at',
                'low_stock_threshold',
                'default_supplier_id',
                'company_id',
                'outlet_id',
                'item_id',
                'variant_id',
                'label_tracking_enabled'
            ]);

            // add back company_id to maintain integrity
            $table->foreignUlid('company_id')->constrained('companies');
            $table->string('name')->nullable();
            $table->foreignUlid('category_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('selling_price', 16, 4)->default(0);
        });

        // Add pivot column
        Schema::table('inventory_outlet', function (Blueprint $table) {
            $table->boolean('is_enabled')->default(true)->nullable();
            $table->decimal('current_quantity', 16, 3)->default(0);
            $table->decimal('low_stock_threshold', 16, 3)->default(0);
            $table->dateTime('low_stock_notified_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // // Add back columns to inventories table
        // Schema::table('inventories', function (Blueprint $table) {
        //     $table->foreignUlid('item_id')->constrained('items')->cascadeOnDelete();
        //     $table->foreignUlid('variant_id')->nullable()->constrained('variant_options')->nullOnDelete();
        //     $table->boolean('label_tracking_enabled')->default(false);

        //     // Restore unique constraint
        //     $table->unique(['company_id', 'outlet_id', 'item_id', 'variant_id'], 'inventories_unique_location_item');
        // });

        // // Remove inventory_id from items table
        // Schema::table('items', function (Blueprint $table) {
        //     $table->dropForeign(['inventory_id']);
        //     $table->dropColumn('inventory_id');
        // });
    }
};
