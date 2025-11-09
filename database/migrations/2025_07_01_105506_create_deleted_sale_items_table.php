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
        Schema::create('deleted_sale_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('staff_name')->nullable();
            $table->string('order_number')->nullable();
            $table->string('item_quantity')->nullable();
            $table->string('item_price')->nullable();
            $table->string('item_total_price')->nullable();
            $table->string('item_name')->nullable();
            $table->string('item_sku')->nullable();
            $table->json('item_modifiers')->nullable();
            $table->json('item_variant')->nullable();
            $table->string('pos_device_name')->nullable();
            $table->string('pos_device_code')->nullable();
            $table->string('outlet_name')->nullable();
            $table->foreignUlid('outlet_id')->nullable()->constrained();
            $table->foreignUlid('company_id')->nullable()->constrained();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deleted_sale_items');
    }
};
