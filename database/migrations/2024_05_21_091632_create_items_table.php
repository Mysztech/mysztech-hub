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
        Schema::create('items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name')->comment('item name');
            $table->foreignUlid('category_id')->nullable()->comment('Category id for the item');
            $table->string('barcode')->nullable()->comment('Item barcode');
            $table->string('description')->nullable()->comment('Item description');
            $table->enum('sold_by', ItemSoldByEnum::toValues())->default(ItemSoldByEnum::Item()->value)->comment('1. Item 
2. Measurement');
            $table->string('sku')->nullable()->comment('Stock keeping unit');
            $table->float('price')->nullable()->comment('Item price');
            $table->float('cost')->nullable()->comment('Item cost');
            $table->foreignUlid('item_representation_id')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
