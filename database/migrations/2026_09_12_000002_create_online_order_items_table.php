<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('online_order_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('online_order_id')->constrained()->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignUlid('item_id')->nullable()->constrained()->nullOnDelete()->cascadeOnUpdate();
            $table->foreignUlid('inventory_id')->nullable()->constrained()->nullOnDelete()->cascadeOnUpdate();
            $table->foreignUlid('category_id')->nullable()->constrained()->nullOnDelete()->cascadeOnUpdate();
            $table->string('item_name');
            $table->string('sku')->nullable();
            $table->decimal('quantity', 20, 3);
            $table->decimal('unit_price', 20, 3);
            $table->decimal('modifier_total', 20, 3)->default(0);
            $table->decimal('tax_amount', 20, 3)->default(0);
            $table->decimal('line_total', 20, 3);
            $table->json('variant_snapshot')->nullable();
            $table->json('modifier_snapshot')->nullable();
            $table->json('tax_snapshot')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('online_order_items');
    }
};
