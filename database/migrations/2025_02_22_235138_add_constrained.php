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
        Schema::table('sale_items', function (Blueprint $table) {
            $table->foreignUlid('tax_id')->nullable()->after('sale_id')->comment('Tax id');
            $table->foreignUlid('discount_id')->nullable()->after('tax_id')->comment('Discount id');
            $table->foreign('item_id')->references('id')->on('items')->onDelete('cascade')->onUpdate('cascade')->comment('Item id')->change();
            $table->foreign('category_id')->references('id')->on('categories')->onDelete('cascade')->onUpdate('cascade')->comment('Item Category')->change();
            $table->foreign('sale_id')->references('id')->on('sales')->onDelete('cascade')->onUpdate('cascade')->comment('Sale id')->change();
            $table->foreign('tax_id')->references('id')->on('taxes')->onDelete('cascade')->onUpdate('cascade')->comment('Tax id')->change();
            $table->foreign('discount_id')->references('id')->on('discounts')->onDelete('cascade')->onUpdate('cascade')->comment('Discount id')->change();
        });

        Schema::table('items', function (Blueprint $table) {
            $table->foreign('category_id')->references('id')->on('categories')->nullable()->onDelete('cascade')->onUpdate('cascade')->comment('Category id for the item');
            $table->foreign('item_representation_id')->references('id')->on('item_representations')->nullable()->onDelete('cascade')->onUpdate('cascade');
        });

        Schema::table('sale_modifiers', function (Blueprint $table) {
            $table->foreign('sale_item_id')->references('id')->on('sale_items')->onDelete('cascade')->onUpdate('cascade')->comment('Sale item id');
            $table->foreign('modifier_id')->references('id')->on('modifiers')->onDelete('cascade')->onUpdate('cascade')->comment('Modifier id');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->foreign('staff_id')->references('id')->on('staff')->onDelete('cascade')->onUpdate('cascade')->comment('Staff id');
            $table->foreign('predefined_order_id')->references('id')->on('predefined_orders')->onDelete('cascade')->onUpdate('cascade')->comment('Predefined Order id');
            $table->foreign('order_option_id')->references('id')->on('order_options')->onDelete('cascade')->onUpdate('cascade')->comment('Order Option id');
            $table->foreign('outlet_id')->references('id')->on('outlets')->onDelete('cascade')->onUpdate('cascade')->comment('Outlet id');
        });

        Schema::table('sale_variants', function (Blueprint $table) {
            $table->foreign('sale_item_id')->references('id')->on('sale_items')->onDelete('cascade')->onUpdate('cascade')->comment('Sale item id');
            $table->foreign('sale_variant_option_id')->references('id')->on('sale_variant_options')->onDelete('cascade')->onUpdate('cascade')->comment('Sale variant option id');
            $table->foreign('variant_id')->references('id')->on('variants')->onDelete('cascade')->onUpdate('cascade')->comment('Variant id');
        });

        Schema::table('sale_variant_options', function (Blueprint $table) {
            $table->foreign('variant_option_id')->references('id')->on('variant_options')->onDelete('cascade')->onUpdate('cascade')->comment('Variant option id');
        });

        Schema::table('staff', function (Blueprint $table) {
            $table->foreign('current_shift_id')->references('id')->on('shifts')->onDelete('SET NULL')->onUpdate('cascade')->comment('Shift id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
