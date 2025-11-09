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
        Schema::create('modifier_options', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('modifier_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade')->comment('Modifier id');
            $table->foreignUlid('sale_modifier_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade');
            $table->string('name')->comment('Modifier option name');
            $table->decimal('price')->nullable()->comment('Modifier option price');
            $table->decimal('cost')->nullable()->comment('Modifier option cost');
            $table->integer('order_column')->nullable()->comment("Spatie Sortable");
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('modifier_options');
    }
};
