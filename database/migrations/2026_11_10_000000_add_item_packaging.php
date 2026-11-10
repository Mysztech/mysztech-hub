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

        Schema::create('item_packaging_unit', function (Blueprint $table) {
            $table->foreignUlid('item_id')->constrained('items')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignUlid('unit_item_id')->constrained('items')->restrictOnDelete()->cascadeOnUpdate();
            $table->decimal('quantity', 12, 3);
            $table->timestamps();

            $table->unique(['item_id', 'unit_item_id']);
            $table->index('unit_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_packaging_unit');

        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('packaging_enabled');
        });
    }
};
