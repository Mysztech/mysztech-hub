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
        Schema::create('sale_variants', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('sale_item_id')->comment('Sale item id');
            $table->foreignUlid('sale_variant_option_id')->comment('Sale variant option id');
            $table->foreignUlid('variant_id')->comment('Variant id');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_variants');
    }
};
