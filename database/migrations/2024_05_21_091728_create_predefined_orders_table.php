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
        Schema::create('predefined_orders', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('outlet_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade')->comment('Outlet id');
            $table->string('name')->comment('Prdefined order name');
            $table->boolean('is_occupied')->comment('To determine if Predefined Order has a Sale')->default(false);
            $table->string('remarks')->nullable();
            $table->integer('order_column')->nullable()->comment("Spatie Sortable");
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('predefined_orders');
    }
};
