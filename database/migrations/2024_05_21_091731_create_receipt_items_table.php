<?php

use App\Enums\ItemSoldByEnum;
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
        Schema::create('receipt_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('receipt_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade')->comment('Receipt id');
            $table->foreignUlid('category_id')->nullable()->constrained()->onDelete('set null')->onUpdate('cascade');
            $table->foreignUlid('item_id')->nullable()->constrained()->onDelete('set null')->onUpdate('cascade');
            $table->string('sku')->nullable()->comment('Receipt item stock keeping unit');
            $table->string('barcode')->nullable()->comment('Receipt item barcod');
            $table->string('name')->comment('Receipt item name');
            $table->decimal('price')->comment('Receipt item name');
            $table->decimal('quantity', places: 3)->comment('Quantity item in the receipt');
            $table->decimal('total_discount')->nullable()->comment('Discount amount');
            $table->decimal('total_tax')->nullable()->comment('Tax amount');
            $table->decimal('net_sale')->comment('Item net sales');
            $table->string('category')->nullable()->comment('Category’s name');
            $table->boolean('is_refunded')->default(false);
            $table->string('modifiers')->nullable()->comment('Modifier json (name, option), cast to array');
            $table->string('variants')->nullable()->comment('Variant json (name, option), cast to array');
            $table->string('discounts')->nullable()->comment('Discount json (name, value), cast to array');
            $table->string('taxes')->nullable()->comment('Tax json (name, value), cast to array');
            $table->decimal('cost')->nullable();
            $table->enum('sold_by', ItemSoldByEnum::toValues())->comment('1. Item 
2. Measurement')->default(ItemSoldByEnum::Item()->value);
            $table->text('comment')->nullable();
            $table->decimal('total_refunded')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('receipt_items');
    }
};
