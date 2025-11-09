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
        Schema::create('outlets', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name')->comment('Outlets’ name');
            $table->string('address')->comment('address');
            $table->string('postcode')->comment('postcode');
            $table->string('phone_no')->nullable()->comment('Outlets’s contact number');
            $table->text('description')->nullable()->comment('Description about outlets');
            $table->foreignUlid('company_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade');
            $table->boolean('is_enabled_open_order')->default(true);
            $table->foreignId('world_country_id')->constrained();
            $table->foreignId('world_division_id')->constrained();
            $table->foreignId('world_city_id')->constrained();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('outlets');
    }
};
