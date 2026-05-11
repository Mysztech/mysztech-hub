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
        Schema::create('access_controls', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('company_id')->unique()->constrained()->onDelete('cascade')->onUpdate('cascade');
            $table->integer('duration')->nullable()->comment('Duration in days');
            $table->date('start_date')->nullable()->comment('Access start date');
            $table->date('end_date')->nullable()->comment('Access end date');
            $table->boolean('is_active')->default(false)->comment('Whether access control is active');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('access_controls');
    }
};
