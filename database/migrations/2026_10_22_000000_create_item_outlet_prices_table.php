<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_outlet_prices', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('item_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignUlid('outlet_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            // Empty string identifies a simple item; variants use their stable JSON option id.
            $table->string('variant_key')->default('');
            $table->decimal('selling_price', 16, 4);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['item_id', 'outlet_id', 'variant_key'], 'item_outlet_prices_unique');
            $table->index('outlet_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_outlet_prices');
    }
};
