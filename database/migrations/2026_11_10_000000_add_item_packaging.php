<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->boolean('packaging_enabled')->default(false)->after('outlet_pricing_enabled');
        });

        Schema::create('item_packaging_sets', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('item_id')->constrained('items')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('name');
            $table->unsignedInteger('selection_count');
            $table->unsignedInteger('order_column')->default(0);
            $table->timestamps();

            $table->index('item_id');
        });

        Schema::create('item_packaging_set_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('item_packaging_set_id')->constrained('item_packaging_sets')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignUlid('unit_item_id')->constrained('items')->cascadeOnDelete()->cascadeOnUpdate();
            $table->timestamps();

            $table->unique(['item_packaging_set_id', 'unit_item_id'], 'ipsi_set_unit_unique');
            $table->index('unit_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_packaging_set_items');
        Schema::dropIfExists('item_packaging_sets');

        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('packaging_enabled');
        });
    }
};
