<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Removes ON DELETE CASCADE from foreign keys, keeping only ON UPDATE CASCADE
     */
    public function up(): void
    {
        // List of foreign keys to modify: [table => [old_constraint_name => [column, references_table]]]
        $foreignKeys = [
            'outlets' => [
                'outlets_company_id_foreign' => ['company_id', 'companies'],
            ],
            'categories' => [
                'categories_company_id_foreign' => ['company_id', 'companies'],
            ],
            'category_discount' => [
                'category_discount_category_id_foreign' => ['category_id', 'categories'],
                'category_discount_discount_id_foreign' => ['discount_id', 'discounts'],
            ],
            'item_modifier' => [
                'item_modifier_item_id_foreign' => ['item_id', 'items'],
                'item_modifier_modifier_id_foreign' => ['modifier_id', 'modifiers'],
            ],
            'discount_outlet' => [
                'discount_outlet_discount_id_foreign' => ['discount_id', 'discounts'],
                'discount_outlet_outlet_id_foreign' => ['outlet_id', 'outlets'],
            ],
            'discount_saleitem' => [
                'discount_saleitem_discount_id_foreign' => ['discount_id', 'discounts'],
                'discount_saleitem_sale_item_id_foreign' => ['sale_item_id', 'sale_items'],
            ],
            'modifier_outlet' => [
                'modifier_outlet_modifier_id_foreign' => ['modifier_id', 'modifiers'],
                'modifier_outlet_outlet_id_foreign' => ['outlet_id', 'outlets'],
            ],
            'staff' => [
                'staff_company_id_foreign' => ['company_id', 'companies'],
            ],
            'modifier_options' => [
                'modifier_options_modifier_id_foreign' => ['modifier_id', 'modifiers'],
                'modifier_options_sale_modifier_id_foreign' => ['sale_modifier_id', 'sale_modifiers'],
            ],
            'modifier_item' => [
                'modifier_item_modifier_id_foreign' => ['modifier_id', 'modifiers'],
                'modifier_item_item_id_foreign' => ['item_id', 'items'],
            ],
            'outlet_modifier' => [
                'outlet_modifier_outlet_id_foreign' => ['outlet_id', 'outlets'],
                'outlet_modifier_modifier_id_foreign' => ['modifier_id', 'modifiers'],
            ],
            'outlet_variant' => [
                'outlet_variant_outlet_id_foreign' => ['outlet_id', 'outlets'],
                'outlet_variant_variant_id_foreign' => ['variant_id', 'variants'],
            ],
            'inventory_outlet' => [
                'inventory_outlet_outlet_id_foreign' => ['outlet_id', 'outlets'],
                'inventory_outlet_inventory_id_foreign' => ['inventory_id', 'inventories'],
            ],
        ];

        foreach ($foreignKeys as $table => $constraints) {
            foreach ($constraints as $constraintName => $config) {
                [$column, $refTable] = $config;
                $this->modifyForeignKey($table, $column, $refTable, $constraintName);
            }
        }
    }

    /**
     * Reverse the migrations.
     * Re-adds ON DELETE CASCADE to foreign keys
     */
    public function down(): void
    {
        // List of foreign keys to restore: [table => [constraint_name => [column, references_table]]]
        $foreignKeys = [
            'outlets' => [
                'outlets_company_id_foreign' => ['company_id', 'companies'],
            ],
            'categories' => [
                'categories_company_id_foreign' => ['company_id', 'companies'],
            ],
            'category_discount' => [
                'category_discount_category_id_foreign' => ['category_id', 'categories'],
                'category_discount_discount_id_foreign' => ['discount_id', 'discounts'],
            ],
            'item_modifier' => [
                'item_modifier_item_id_foreign' => ['item_id', 'items'],
                'item_modifier_modifier_id_foreign' => ['modifier_id', 'modifiers'],
            ],
            'discount_outlet' => [
                'discount_outlet_discount_id_foreign' => ['discount_id', 'discounts'],
                'discount_outlet_outlet_id_foreign' => ['outlet_id', 'outlets'],
            ],
            'discount_saleitem' => [
                'discount_saleitem_discount_id_foreign' => ['discount_id', 'discounts'],
                'discount_saleitem_sale_item_id_foreign' => ['sale_item_id', 'sale_items'],
            ],
            'modifier_outlet' => [
                'modifier_outlet_modifier_id_foreign' => ['modifier_id', 'modifiers'],
                'modifier_outlet_outlet_id_foreign' => ['outlet_id', 'outlets'],
            ],
            'staff' => [
                'staff_company_id_foreign' => ['company_id', 'companies'],
            ],
            'modifier_options' => [
                'modifier_options_modifier_id_foreign' => ['modifier_id', 'modifiers'],
                'modifier_options_sale_modifier_id_foreign' => ['sale_modifier_id', 'sale_modifiers'],
            ],
            'modifier_item' => [
                'modifier_item_modifier_id_foreign' => ['modifier_id', 'modifiers'],
                'modifier_item_item_id_foreign' => ['item_id', 'items'],
            ],
            'outlet_modifier' => [
                'outlet_modifier_outlet_id_foreign' => ['outlet_id', 'outlets'],
                'outlet_modifier_modifier_id_foreign' => ['modifier_id', 'modifiers'],
            ],
            'outlet_variant' => [
                'outlet_variant_outlet_id_foreign' => ['outlet_id', 'outlets'],
                'outlet_variant_variant_id_foreign' => ['variant_id', 'variants'],
            ],
            'inventory_outlet' => [
                'inventory_outlet_outlet_id_foreign' => ['outlet_id', 'outlets'],
                'inventory_outlet_inventory_id_foreign' => ['inventory_id', 'inventories'],
            ],
        ];

        foreach ($foreignKeys as $table => $constraints) {
            foreach ($constraints as $constraintName => $config) {
                [$column, $refTable] = $config;
                $this->modifyForeignKeyWithDelete($table, $column, $refTable, $constraintName);
            }
        }
    }

    /**
     * Modify foreign key to remove ON DELETE CASCADE, keep ON UPDATE CASCADE
     */
    private function modifyForeignKey($table, $column, $refTable, $constraintName)
    {
        $database = DB::connection()->getDatabaseName();
        
        // Try to drop the existing constraint
        try {
            DB::statement("ALTER TABLE `$table` DROP FOREIGN KEY `$constraintName`");
        } catch (\Exception $e) {
            // Constraint might not exist, that's okay
        }

        // Create the new constraint without ON DELETE CASCADE
        try {
            DB::statement("ALTER TABLE `$table` ADD CONSTRAINT `$constraintName` FOREIGN KEY (`$column`) REFERENCES `$refTable`(id) ON UPDATE CASCADE");
        } catch (\Exception $e) {
            // Log but continue - constraint might already exist
        }
    }

    /**
     * Modify foreign key to add back ON DELETE CASCADE
     */
    private function modifyForeignKeyWithDelete($table, $column, $refTable, $constraintName)
    {
        // Try to drop the existing constraint
        try {
            DB::statement("ALTER TABLE `$table` DROP FOREIGN KEY `$constraintName`");
        } catch (\Exception $e) {
            // Constraint might not exist, that's okay
        }

        // Create the new constraint with ON DELETE CASCADE and ON UPDATE CASCADE
        try {
            DB::statement("ALTER TABLE `$table` ADD CONSTRAINT `$constraintName` FOREIGN KEY (`$column`) REFERENCES `$refTable`(id) ON DELETE CASCADE ON UPDATE CASCADE");
        } catch (\Exception $e) {
            // Log but continue - constraint might already exist
        }
    }
};