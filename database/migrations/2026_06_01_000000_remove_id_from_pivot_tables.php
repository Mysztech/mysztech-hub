<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migration.
     */
    public function up(): void
    {
        // List of pivot tables
        $pivotTables = [
            'item_tax',
            'item_modifier',
            'company_feature',
            'category_discount',
            'order_option_tax',
            'discount_item',
            'outlet_tax',
            'item_outlet',
            'category_tax',
            'outlet_payment_type',
            'outlet_variant',
            'discount_outlet',
            'outlet_modifier',
            'outlet_staff',
            'modifier_outlet',
            'discount_sale_item',
            'category_modifier',
            'outlet_supplier',
            'inventory_outlet',
        ];

        // Remove 'id' column from each pivot table
        foreach ($pivotTables as $table) {
            if (Schema::hasColumn($table, 'id')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->dropColumn('id');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // List of pivot tables
        $pivotTables = [
            'item_tax',
            'item_modifier',
            'company_feature',
            'category_discount',
            'order_option_tax',
            'discount_item',
            'outlet_tax',
            'item_outlet',
            'category_tax',
            'outlet_payment_type',
            'outlet_variant',
            'discount_outlet',
            'outlet_modifier',
            'outlet_staff',
            'modifier_outlet',
            'discount_sale_item',
            'category_modifier',
            'outlet_supplier',
            'inventory_outlet',
        ];

        // Add 'id' column back to each pivot table
        foreach ($pivotTables as $tableName) {
            if (! Schema::hasColumn($tableName, 'id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->id()->first();
                });
            }
        }
    }
};
