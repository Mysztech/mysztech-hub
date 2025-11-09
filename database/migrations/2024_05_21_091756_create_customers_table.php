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
        Schema::create('customers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name')->comment('Customer name');
            $table->string('email')->unique()->nullable();
            $table->string('phone_no')->unique()->nullable();
            $table->text('address')->nullable();
            $table->string('postcode')->nullable();
            $table->foreignId('world_city_id')->nullable()->constrained();
            $table->foreignId('world_division_id')->nullable()->constrained();
            $table->foreignId('world_country_id')->nullable()->constrained();
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
