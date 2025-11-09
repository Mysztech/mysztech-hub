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
        Schema::create('error_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->longText('description')->nullable();
            $table->foreignUlid('pos_device_id')->nullable()->constrained();
            $table->string('device_name')->nullable();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->string('current_user_name')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('error_logs');
    }
};
