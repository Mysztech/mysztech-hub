<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MySQL's InnoDB automatically creates an index on every foreign key column.
 * PostgreSQL does not, and Laravel's ->constrained()/foreignUlid() helpers
 * used throughout this schema only add the FK constraint itself, never a
 * supporting index. The result: every one of these 134 columns silently lost
 * its index when the schema moved from MySQL to PostgreSQL.
 *
 * Found via Phase 3 verification: SalesByCategory::generateQuery() ran for
 * 3+ minutes on real data (receipt_items has 325,885 rows and no index on
 * category_id) where the equivalent MySQL query was fast. The same gap
 * exists across nearly every large table in the schema -- this is not
 * specific to one file or one query.
 *
 * These are plain leading-column indexes, matching what MySQL provided
 * automatically. Composite/covering indexes for specific hot query paths can
 * still be added separately later if profiling shows a need.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_key_access_events', function (Blueprint $table) {
            $table->index('api_key_id');
        });

        Schema::table('api_key_admin_events', function (Blueprint $table) {
            $table->index('api_key_id');
        });

        Schema::table('cash_drawer_logs', function (Blueprint $table) {
            $table->index('company_id');
            $table->index('shift_id');
        });

        Schema::table('cash_managements', function (Blueprint $table) {
            $table->index('shift_id');
            $table->index('staff_id');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->index('company_id');
        });

        Schema::table('category_discount', function (Blueprint $table) {
            $table->index('category_id');
            $table->index('discount_id');
        });

        Schema::table('category_modifier', function (Blueprint $table) {
            $table->index('category_id');
            $table->index('modifier_id');
        });

        Schema::table('category_tax', function (Blueprint $table) {
            $table->index('category_id');
            $table->index('tax_id');
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->index('registered_by');
        });

        Schema::table('company_feature', function (Blueprint $table) {
            $table->index('company_id');
            $table->index('feature_id');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->index('company_id');
            $table->index('world_city_id');
            $table->index('world_country_id');
            $table->index('world_division_id');
        });

        Schema::table('deleted_sale_items', function (Blueprint $table) {
            $table->index('company_id');
            $table->index('outlet_id');
        });

        Schema::table('department_printers', function (Blueprint $table) {
            $table->index('company_id');
        });

        Schema::table('discount_item', function (Blueprint $table) {
            $table->index('discount_id');
            $table->index('item_id');
        });

        Schema::table('discount_outlet', function (Blueprint $table) {
            $table->index('discount_id');
            $table->index('outlet_id');
        });

        Schema::table('discount_sale_item', function (Blueprint $table) {
            $table->index('discount_id');
            $table->index('sale_item_id');
        });

        Schema::table('error_logs', function (Blueprint $table) {
            $table->index('pos_device_id');
            $table->index('user_id');
        });

        Schema::table('exports', function (Blueprint $table) {
            $table->index('user_id');
        });

        Schema::table('failed_import_rows', function (Blueprint $table) {
            $table->index('import_id');
        });

        Schema::table('imports', function (Blueprint $table) {
            $table->index('user_id');
        });

        Schema::table('inventories', function (Blueprint $table) {
            $table->index('category_id');
            $table->index('company_id');
            $table->index('updated_by_id');
        });

        Schema::table('inventory_outlet', function (Blueprint $table) {
            $table->index('inventory_id');
            $table->index('outlet_id');
        });

        Schema::table('inventory_transactions', function (Blueprint $table) {
            $table->index('outlet_id');
            $table->index('performed_by_id');
            $table->index('supplier_id');
        });

        Schema::table('item_modifier', function (Blueprint $table) {
            $table->index('modifier_id');
        });

        Schema::table('item_outlet', function (Blueprint $table) {
            $table->index('item_id');
            $table->index('outlet_id');
        });

        Schema::table('item_tax', function (Blueprint $table) {
            $table->index('item_id');
            $table->index('tax_id');
        });

        Schema::table('items', function (Blueprint $table) {
            $table->index('category_id');
            $table->index('inventory_id');
            $table->index('item_representation_id');
        });

        Schema::table('modifier_item', function (Blueprint $table) {
            $table->index('item_id');
            $table->index('modifier_id');
        });

        Schema::table('modifier_options', function (Blueprint $table) {
            $table->index('modifier_id');
            $table->index('sale_modifier_id');
        });

        Schema::table('modifier_outlet', function (Blueprint $table) {
            $table->index('modifier_id');
            $table->index('outlet_id');
        });

        Schema::table('order_option_tax', function (Blueprint $table) {
            $table->index('order_option_id');
            $table->index('tax_id');
        });

        Schema::table('order_options', function (Blueprint $table) {
            $table->index('outlet_id');
        });

        Schema::table('outlet_discount', function (Blueprint $table) {
            $table->index('discount_id');
            $table->index('outlet_id');
        });

        Schema::table('outlet_modifier', function (Blueprint $table) {
            $table->index('modifier_id');
            $table->index('outlet_id');
        });

        Schema::table('outlet_payment_type', function (Blueprint $table) {
            $table->index('outlet_id');
            $table->index('payment_type_id');
        });

        Schema::table('outlet_staff', function (Blueprint $table) {
            $table->index('outlet_id');
            $table->index('staff_id');
        });

        Schema::table('outlet_supplier', function (Blueprint $table) {
            $table->index('outlet_id');
            $table->index('supplier_id');
        });

        Schema::table('outlet_tax', function (Blueprint $table) {
            $table->index('outlet_id');
            $table->index('tax_id');
        });

        Schema::table('outlet_taxes', function (Blueprint $table) {
            $table->index('outlet_id');
            $table->index('tax_id');
        });

        Schema::table('outlet_variant', function (Blueprint $table) {
            $table->index('outlet_id');
            $table->index('variant_id');
        });

        Schema::table('outlet_variants', function (Blueprint $table) {
            $table->index('outlet_id');
            $table->index('variant_id');
        });

        Schema::table('outlets', function (Blueprint $table) {
            $table->index('company_id');
            $table->index('world_city_id');
            $table->index('world_country_id');
            $table->index('world_division_id');
        });

        Schema::table('page_items', function (Blueprint $table) {
            $table->index('page_id');
        });

        Schema::table('pages', function (Blueprint $table) {
            $table->index('outlet_id');
        });

        Schema::table('pos_devices', function (Blueprint $table) {
            $table->index('outlet_id');
        });

        Schema::table('predefined_orders', function (Blueprint $table) {
            $table->index('outlet_id');
        });

        Schema::table('printer_settings', function (Blueprint $table) {
            $table->index('outlet_id');
            $table->index('pos_device_id');
        });

        Schema::table('printing_logs', function (Blueprint $table) {
            $table->index('company_id');
            $table->index('shift_id');
        });

        Schema::table('receipt_items', function (Blueprint $table) {
            $table->index('category_id');
            $table->index('item_id');
            $table->index('receipt_id');
        });

        Schema::table('receipt_settings', function (Blueprint $table) {
            $table->index('outlet_id');
        });

        Schema::table('receipts', function (Blueprint $table) {
            $table->index('ordered_by_staff_id');
            $table->index('shift_id');
        });

        Schema::table('role_groups', function (Blueprint $table) {
            $table->index('company_id');
        });

        Schema::table('role_has_permissions', function (Blueprint $table) {
            $table->index('role_id');
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->index('category_id');
            $table->index('inventory_id');
            $table->index('item_id');
            $table->index('sale_id');
        });

        Schema::table('sale_modifier_options', function (Blueprint $table) {
            $table->index('modifier_option_id');
            $table->index('sale_modifier_id');
        });

        Schema::table('sale_modifiers', function (Blueprint $table) {
            $table->index('modifier_id');
            $table->index('sale_item_id');
        });

        Schema::table('sale_variant_options', function (Blueprint $table) {
            $table->index('variant_option_id');
        });

        Schema::table('sale_variants', function (Blueprint $table) {
            $table->index('sale_item_id');
            $table->index('sale_variant_option_id');
            $table->index('variant_id');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->index('customer_id');
            $table->index('order_option_id');
            $table->index('outlet_id');
            $table->index('predefined_order_id');
            $table->index('staff_id');
        });

        Schema::table('shifts', function (Blueprint $table) {
            $table->index('outlet_id');
            $table->index('pos_device_id');
        });

        Schema::table('slideshows', function (Blueprint $table) {
            $table->index('outlet_id');
        });

        Schema::table('staff', function (Blueprint $table) {
            $table->index('company_id');
            $table->index('current_shift_id');
            $table->index('role_group_id');
            $table->index('user_id');
        });

        Schema::table('table_sections', function (Blueprint $table) {
            $table->index('outlet_id');
        });

        Schema::table('tables', function (Blueprint $table) {
            $table->index('customer_id');
            $table->index('outlet_id');
            $table->index('predefined_order_id');
            $table->index('sale_id');
            $table->index('staff_id');
            $table->index('table_section_id');
        });

        Schema::table('tax_saleitem', function (Blueprint $table) {
            $table->index('sale_item_id');
            $table->index('tax_id');
        });

        Schema::table('timecards', function (Blueprint $table) {
            $table->index('outlet_id');
            $table->index('shift_id');
            $table->index('staff_id');
        });

        Schema::table('variant_options', function (Blueprint $table) {
            $table->index('variant_id');
        });
    }

    public function down(): void
    {
        Schema::table('api_key_access_events', function (Blueprint $table) {
            $table->dropIndex(['api_key_id']);
        });

        Schema::table('api_key_admin_events', function (Blueprint $table) {
            $table->dropIndex(['api_key_id']);
        });

        Schema::table('cash_drawer_logs', function (Blueprint $table) {
            $table->dropIndex(['company_id']);
            $table->dropIndex(['shift_id']);
        });

        Schema::table('cash_managements', function (Blueprint $table) {
            $table->dropIndex(['shift_id']);
            $table->dropIndex(['staff_id']);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex(['company_id']);
        });

        Schema::table('category_discount', function (Blueprint $table) {
            $table->dropIndex(['category_id']);
            $table->dropIndex(['discount_id']);
        });

        Schema::table('category_modifier', function (Blueprint $table) {
            $table->dropIndex(['category_id']);
            $table->dropIndex(['modifier_id']);
        });

        Schema::table('category_tax', function (Blueprint $table) {
            $table->dropIndex(['category_id']);
            $table->dropIndex(['tax_id']);
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropIndex(['registered_by']);
        });

        Schema::table('company_feature', function (Blueprint $table) {
            $table->dropIndex(['company_id']);
            $table->dropIndex(['feature_id']);
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex(['company_id']);
            $table->dropIndex(['world_city_id']);
            $table->dropIndex(['world_country_id']);
            $table->dropIndex(['world_division_id']);
        });

        Schema::table('deleted_sale_items', function (Blueprint $table) {
            $table->dropIndex(['company_id']);
            $table->dropIndex(['outlet_id']);
        });

        Schema::table('department_printers', function (Blueprint $table) {
            $table->dropIndex(['company_id']);
        });

        Schema::table('discount_item', function (Blueprint $table) {
            $table->dropIndex(['discount_id']);
            $table->dropIndex(['item_id']);
        });

        Schema::table('discount_outlet', function (Blueprint $table) {
            $table->dropIndex(['discount_id']);
            $table->dropIndex(['outlet_id']);
        });

        Schema::table('discount_sale_item', function (Blueprint $table) {
            $table->dropIndex(['discount_id']);
            $table->dropIndex(['sale_item_id']);
        });

        Schema::table('error_logs', function (Blueprint $table) {
            $table->dropIndex(['pos_device_id']);
            $table->dropIndex(['user_id']);
        });

        Schema::table('exports', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
        });

        Schema::table('failed_import_rows', function (Blueprint $table) {
            $table->dropIndex(['import_id']);
        });

        Schema::table('imports', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
        });

        Schema::table('inventories', function (Blueprint $table) {
            $table->dropIndex(['category_id']);
            $table->dropIndex(['company_id']);
            $table->dropIndex(['updated_by_id']);
        });

        Schema::table('inventory_outlet', function (Blueprint $table) {
            $table->dropIndex(['inventory_id']);
            $table->dropIndex(['outlet_id']);
        });

        Schema::table('inventory_transactions', function (Blueprint $table) {
            $table->dropIndex(['outlet_id']);
            $table->dropIndex(['performed_by_id']);
            $table->dropIndex(['supplier_id']);
        });

        Schema::table('item_modifier', function (Blueprint $table) {
            $table->dropIndex(['modifier_id']);
        });

        Schema::table('item_outlet', function (Blueprint $table) {
            $table->dropIndex(['item_id']);
            $table->dropIndex(['outlet_id']);
        });

        Schema::table('item_tax', function (Blueprint $table) {
            $table->dropIndex(['item_id']);
            $table->dropIndex(['tax_id']);
        });

        Schema::table('items', function (Blueprint $table) {
            $table->dropIndex(['category_id']);
            $table->dropIndex(['inventory_id']);
            $table->dropIndex(['item_representation_id']);
        });

        Schema::table('modifier_item', function (Blueprint $table) {
            $table->dropIndex(['item_id']);
            $table->dropIndex(['modifier_id']);
        });

        Schema::table('modifier_options', function (Blueprint $table) {
            $table->dropIndex(['modifier_id']);
            $table->dropIndex(['sale_modifier_id']);
        });

        Schema::table('modifier_outlet', function (Blueprint $table) {
            $table->dropIndex(['modifier_id']);
            $table->dropIndex(['outlet_id']);
        });

        Schema::table('order_option_tax', function (Blueprint $table) {
            $table->dropIndex(['order_option_id']);
            $table->dropIndex(['tax_id']);
        });

        Schema::table('order_options', function (Blueprint $table) {
            $table->dropIndex(['outlet_id']);
        });

        Schema::table('outlet_discount', function (Blueprint $table) {
            $table->dropIndex(['discount_id']);
            $table->dropIndex(['outlet_id']);
        });

        Schema::table('outlet_modifier', function (Blueprint $table) {
            $table->dropIndex(['modifier_id']);
            $table->dropIndex(['outlet_id']);
        });

        Schema::table('outlet_payment_type', function (Blueprint $table) {
            $table->dropIndex(['outlet_id']);
            $table->dropIndex(['payment_type_id']);
        });

        Schema::table('outlet_staff', function (Blueprint $table) {
            $table->dropIndex(['outlet_id']);
            $table->dropIndex(['staff_id']);
        });

        Schema::table('outlet_supplier', function (Blueprint $table) {
            $table->dropIndex(['outlet_id']);
            $table->dropIndex(['supplier_id']);
        });

        Schema::table('outlet_tax', function (Blueprint $table) {
            $table->dropIndex(['outlet_id']);
            $table->dropIndex(['tax_id']);
        });

        Schema::table('outlet_taxes', function (Blueprint $table) {
            $table->dropIndex(['outlet_id']);
            $table->dropIndex(['tax_id']);
        });

        Schema::table('outlet_variant', function (Blueprint $table) {
            $table->dropIndex(['outlet_id']);
            $table->dropIndex(['variant_id']);
        });

        Schema::table('outlet_variants', function (Blueprint $table) {
            $table->dropIndex(['outlet_id']);
            $table->dropIndex(['variant_id']);
        });

        Schema::table('outlets', function (Blueprint $table) {
            $table->dropIndex(['company_id']);
            $table->dropIndex(['world_city_id']);
            $table->dropIndex(['world_country_id']);
            $table->dropIndex(['world_division_id']);
        });

        Schema::table('page_items', function (Blueprint $table) {
            $table->dropIndex(['page_id']);
        });

        Schema::table('pages', function (Blueprint $table) {
            $table->dropIndex(['outlet_id']);
        });

        Schema::table('pos_devices', function (Blueprint $table) {
            $table->dropIndex(['outlet_id']);
        });

        Schema::table('predefined_orders', function (Blueprint $table) {
            $table->dropIndex(['outlet_id']);
        });

        Schema::table('printer_settings', function (Blueprint $table) {
            $table->dropIndex(['outlet_id']);
            $table->dropIndex(['pos_device_id']);
        });

        Schema::table('printing_logs', function (Blueprint $table) {
            $table->dropIndex(['company_id']);
            $table->dropIndex(['shift_id']);
        });

        Schema::table('receipt_items', function (Blueprint $table) {
            $table->dropIndex(['category_id']);
            $table->dropIndex(['item_id']);
            $table->dropIndex(['receipt_id']);
        });

        Schema::table('receipt_settings', function (Blueprint $table) {
            $table->dropIndex(['outlet_id']);
        });

        Schema::table('receipts', function (Blueprint $table) {
            $table->dropIndex(['ordered_by_staff_id']);
            $table->dropIndex(['shift_id']);
        });

        Schema::table('role_groups', function (Blueprint $table) {
            $table->dropIndex(['company_id']);
        });

        Schema::table('role_has_permissions', function (Blueprint $table) {
            $table->dropIndex(['role_id']);
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropIndex(['category_id']);
            $table->dropIndex(['inventory_id']);
            $table->dropIndex(['item_id']);
            $table->dropIndex(['sale_id']);
        });

        Schema::table('sale_modifier_options', function (Blueprint $table) {
            $table->dropIndex(['modifier_option_id']);
            $table->dropIndex(['sale_modifier_id']);
        });

        Schema::table('sale_modifiers', function (Blueprint $table) {
            $table->dropIndex(['modifier_id']);
            $table->dropIndex(['sale_item_id']);
        });

        Schema::table('sale_variant_options', function (Blueprint $table) {
            $table->dropIndex(['variant_option_id']);
        });

        Schema::table('sale_variants', function (Blueprint $table) {
            $table->dropIndex(['sale_item_id']);
            $table->dropIndex(['sale_variant_option_id']);
            $table->dropIndex(['variant_id']);
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex(['customer_id']);
            $table->dropIndex(['order_option_id']);
            $table->dropIndex(['outlet_id']);
            $table->dropIndex(['predefined_order_id']);
            $table->dropIndex(['staff_id']);
        });

        Schema::table('shifts', function (Blueprint $table) {
            $table->dropIndex(['outlet_id']);
            $table->dropIndex(['pos_device_id']);
        });

        Schema::table('slideshows', function (Blueprint $table) {
            $table->dropIndex(['outlet_id']);
        });

        Schema::table('staff', function (Blueprint $table) {
            $table->dropIndex(['company_id']);
            $table->dropIndex(['current_shift_id']);
            $table->dropIndex(['role_group_id']);
            $table->dropIndex(['user_id']);
        });

        Schema::table('table_sections', function (Blueprint $table) {
            $table->dropIndex(['outlet_id']);
        });

        Schema::table('tables', function (Blueprint $table) {
            $table->dropIndex(['customer_id']);
            $table->dropIndex(['outlet_id']);
            $table->dropIndex(['predefined_order_id']);
            $table->dropIndex(['sale_id']);
            $table->dropIndex(['staff_id']);
            $table->dropIndex(['table_section_id']);
        });

        Schema::table('tax_saleitem', function (Blueprint $table) {
            $table->dropIndex(['sale_item_id']);
            $table->dropIndex(['tax_id']);
        });

        Schema::table('timecards', function (Blueprint $table) {
            $table->dropIndex(['outlet_id']);
            $table->dropIndex(['shift_id']);
            $table->dropIndex(['staff_id']);
        });

        Schema::table('variant_options', function (Blueprint $table) {
            $table->dropIndex(['variant_id']);
        });
    }
};
