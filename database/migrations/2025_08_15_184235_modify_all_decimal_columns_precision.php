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
        // Update receipts table decimal columns
        Schema::table('receipts', function (Blueprint $table) {
            $table->decimal('cash', 20, 2)->change();
            $table->decimal('total_discount', 20, 2)->change();
            $table->decimal('payable_amount', 20, 2)->change();
            $table->decimal('cost', 20, 2)->change();
            $table->decimal('gross_sale', 20, 2)->change();
            $table->decimal('net_sale', 20, 2)->change();
            $table->decimal('total_collected', 20, 2)->change();
            $table->decimal('gross_profit', 20, 2)->change();
            $table->decimal('total_taxes', 20, 2)->nullable()->change();
            $table->decimal('adjusted_price', 20, 2)->nullable()->change();
            $table->decimal('total_cash_rounding', 20, 2)->nullable()->change();
            $table->decimal('total_included_taxes', 20, 2)->nullable()->change();
        });

        // Update receipt_items table decimal columns
        Schema::table('receipt_items', function (Blueprint $table) {
            $table->decimal('price', 20, 2)->change();
            $table->decimal('quantity', 20, 3)->change();
            $table->decimal('total_discount', 20, 2)->nullable()->change();
            $table->decimal('total_tax', 20, 2)->nullable()->change();
            $table->decimal('net_sale', 20, 2)->change();
            $table->decimal('cost', 20, 2)->nullable()->change();
            $table->decimal('total_refunded', 20, 2)->nullable()->change();
            $table->decimal('gross_amount', 20, 2)->change();
            $table->decimal('tax_included_after_discount', 20, 2)->change();
        });

        // Update sale_items table decimal columns
        Schema::table('sale_items', function (Blueprint $table) {
            $table->decimal('price', 20, 3)->change();
            $table->decimal('quantity', 20, 3)->change();
            $table->decimal('cost', 20, 3)->nullable()->change();
            $table->decimal('discount_total', 20, 3)->nullable()->change();
            $table->decimal('tax_after_discount', 20, 3)->nullable()->change();
            $table->decimal('total_after_disc_and_tax', 20, 3)->nullable()->change();
            $table->decimal('tax_included_after_discount', 20, 2)->change();
        });

        // Update shifts table decimal columns
        Schema::table('shifts', function (Blueprint $table) {
            $table->decimal('starting_cash', 20, 2)->change();
            $table->decimal('expected_cash', 20, 2)->nullable()->change();
            $table->decimal('actual_cash', 20, 2)->nullable()->change();
            $table->decimal('short_cash', 20, 2)->nullable()->change();
            $table->decimal('cash_payments', 20, 2)->nullable()->change();
            $table->decimal('cash_refunds', 20, 2)->nullable()->change();
        });

        // Update discounts table decimal columns
        Schema::table('discounts', function (Blueprint $table) {
            $table->decimal('value', 20, 2)->change();
        });

        // Update modifier_options table decimal columns
        Schema::table('modifier_options', function (Blueprint $table) {
            $table->decimal('price', 20, 2)->nullable()->change();
            $table->decimal('cost', 20, 2)->nullable()->change();
        });

        // Update variant_options table decimal columns
        Schema::table('variant_options', function (Blueprint $table) {
            $table->decimal('price', 20, 2)->nullable()->change();
            $table->decimal('cost', 20, 2)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert receipts table decimal columns
        Schema::table('receipts', function (Blueprint $table) {
            $table->decimal('cash', 8, 2)->change();
            $table->decimal('total_discount', 8, 2)->change();
            $table->decimal('payable_amount', 8, 2)->change();
            $table->decimal('cost', 8, 2)->change();
            $table->decimal('gross_sale', 8, 2)->change();
            $table->decimal('net_sale', 8, 2)->change();
            $table->decimal('total_collected', 8, 2)->change();
            $table->decimal('gross_profit', 8, 2)->change();
            $table->decimal('total_taxes', 8, 2)->nullable()->change();
            $table->decimal('adjusted_price', 8, 2)->nullable()->change();
            $table->decimal('total_cash_rounding', 8, 2)->nullable()->change();
            $table->decimal('total_included_taxes', 8, 2)->nullable()->change();
        });

        // Revert receipt_items table decimal columns
        Schema::table('receipt_items', function (Blueprint $table) {
            $table->decimal('price', 8, 2)->change();
            $table->decimal('quantity', 8, 3)->change();
            $table->decimal('total_discount', 8, 2)->nullable()->change();
            $table->decimal('total_tax', 8, 2)->nullable()->change();
            $table->decimal('net_sale', 8, 2)->change();
            $table->decimal('cost', 8, 2)->nullable()->change();
            $table->decimal('total_refunded', 8, 2)->nullable()->change();
            $table->decimal('gross_amount', 8, 2)->change();
            $table->decimal('tax_included_after_discount', 8, 2)->change();
        });

        // Revert sale_items table decimal columns
        Schema::table('sale_items', function (Blueprint $table) {
            $table->decimal('price', 8, 3)->change();
            $table->decimal('quantity', 8, 3)->change();
            $table->decimal('cost', 10, 3)->nullable()->change();
            $table->decimal('discount_total', 10, 3)->nullable()->change();
            $table->decimal('tax_after_discount', 10, 3)->nullable()->change();
            $table->decimal('total_after_disc_and_tax', 10, 3)->nullable()->change();
            $table->decimal('tax_included_after_discount', 8, 2)->change();
        });

        // Revert shifts table decimal columns
        Schema::table('shifts', function (Blueprint $table) {
            $table->decimal('starting_cash', 8, 2)->change();
            $table->decimal('expected_cash', 8, 2)->nullable()->change();
            $table->decimal('actual_cash', 8, 2)->nullable()->change();
            $table->decimal('short_cash', 8, 2)->nullable()->change();
            $table->decimal('cash_payments', 8, 2)->nullable()->change();
            $table->decimal('cash_refunds', 8, 2)->nullable()->change();
        });

        // Revert discounts table decimal columns
        Schema::table('discounts', function (Blueprint $table) {
            $table->decimal('value', 8, 2)->change();
        });

        // Revert modifier_options table decimal columns
        Schema::table('modifier_options', function (Blueprint $table) {
            $table->decimal('price', 8, 2)->nullable()->change();
            $table->decimal('cost', 8, 2)->nullable()->change();
        });

        // Revert variant_options table decimal columns
        Schema::table('variant_options', function (Blueprint $table) {
            $table->decimal('price', 8, 2)->nullable()->change();
            $table->decimal('cost', 8, 2)->nullable()->change();
        });
    }
};
