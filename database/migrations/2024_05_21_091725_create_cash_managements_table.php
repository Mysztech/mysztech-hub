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
        Schema::create('cash_managements', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('staff_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade');
            $table->foreignUlid('shift_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade');
            $table->float('amount')->comment('(+) PayIn, 
(-)Payout');
            $table->string('comment')->nullable()->comment('Cash comment');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_managements');
    }
};
