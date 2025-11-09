<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->ulid('variant_option_id')->nullable()->comment('Variant option ID');
            $table->decimal('cost', 10, 3)->nullable()->comment('Cost of the item');
            $table->string('sold_by')->nullable()->comment('How the item was sold');
            $table->boolean('is_voided')->default(false)->comment('Whether the item is voided');
            $table->boolean('is_printed_voided')->default(false)->comment('Whether the voided item was printed');
            $table->boolean('is_printed_kitchen')->default(false)->comment('Whether the item was printed to kitchen');
            $table->decimal('discount_total', 10, 3)->nullable()->comment('Total discount amount');
            $table->decimal('tax_after_discount', 10, 3)->nullable()->comment('Tax amount after discount');
            $table->decimal('total_after_disc_and_tax', 10, 3)->nullable()->comment('Total amount after discount and tax');
            $table->json('modifier_json')->nullable()->comment('JSON data for modifiers');
            // Note: variant_option_json already exists in the original migration
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropColumn([
                'variant_option_id',
                'cost',
                'sold_by',
                'is_voided',
                'is_printed_voided',
                'is_printed_kitchen',
                'discount_total',
                'tax_after_discount',
                'total_after_disc_and_tax',
                'modifier_json'
            ]);
        });
    }
};
