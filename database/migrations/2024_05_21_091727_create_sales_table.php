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
        Schema::create('sales', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('staff_id')->comment('Staff id');
            $table->foreignUlid('predefined_order_id')->nullable()->comment('Predefined Order id');
            $table->foreignUlid('order_option_id')->nullable()->comment('Order Option id');
            $table->foreignUlid('outlet_id')->comment('Outlet id');
            $table->string('name')->comment('Sale’s name');
            $table->string('remarks')->nullable();
            $table->float('total_price');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
