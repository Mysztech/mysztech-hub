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
        Schema::create('variant_options', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('variant_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade')->comment('Variant id');
            $table->string('sku')->nullable()->comment('Variant option stock keeping unit');
            $table->string('barcode')->nullable()->comment('Variant option barcode');
            $table->string('name')->comment('Variant option name');
            $table->decimal('price')->nullable()->comment('Variant option price');
            $table->decimal('cost')->nullable()->comment('Variant option cost');
            $table->integer('order_column')->nullable()->comment("Spatie Sortable");
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('variant_options');
    }
};
