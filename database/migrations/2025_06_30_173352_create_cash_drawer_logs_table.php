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
        Schema::create('cash_drawer_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('pos_device_id')->nullable();
            $table->string('pos_device_name')->nullable();
            $table->longText('activity')->nullable();
            $table->string('staff_name')->nullable();
            $table->foreignUlid('shift_id')->nullable()->constrained();
            $table->datetime('shift_start_at')->nullable();
            $table->foreignUlid('company_id')->nullable()->constrained();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_drawer_logs');
    }
};
