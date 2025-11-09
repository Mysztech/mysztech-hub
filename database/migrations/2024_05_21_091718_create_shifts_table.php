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
        Schema::create('shifts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('outlet_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade')->comment('Outlet id');
            $table->decimal('starting_cash')->comment('Starting cash for the shift');
            $table->decimal('expected_cash')->nullable()->comment('Expected cash during work in the shift');
            $table->decimal('actual_cash')->nullable()->comment('Actual cash receive for the shift');
            $table->decimal('short_cash')->nullable()->comment('Short cash for the shift');
            $table->boolean('is_print')->default(false);
            $table->timestamp('closed_at')->nullable()->comment('Time and date the shift closed');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shifts');
    }
};
