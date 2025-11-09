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
        Schema::create('staff', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('pin')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->comment('Foreign Key');
            $table->foreignUlid('company_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade');
            $table->foreignUlid('current_shift_id')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff');
    }
};
