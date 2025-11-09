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
        Schema::create('sale_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('item_id')->nullable()->comment('Item id');
            $table->foreignUlid('category_id')->nullable()->comment('Item Category');
            $table->foreignUlid('sale_id')->comment('Sale id');
            $table->foreignUlid('tax_id')->nullable()->comment('Tax id');
            $table->foreignUlid('discount_id')->nullable()->comment('Discount id');
            $table->decimal('price', places: 3)->comment('Sale item price');
            $table->decimal('quantity', places: 3)->comment('Quantity of item that had been sale');
            $table->string('comments')->comment('Comments for the sale item');
            $table->json('variant_option_json')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_items');
    }
};
