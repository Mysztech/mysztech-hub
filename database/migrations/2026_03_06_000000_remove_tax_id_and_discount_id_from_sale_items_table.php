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
        Schema::table('sale_items', function (Blueprint $table) {
            // Drop foreign key constraints first
            $table->dropForeign(['tax_id']);
            $table->dropForeign(['discount_id']);

            // Then drop the columns
            $table->dropColumn(['tax_id', 'discount_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            // Add columns back
            $table->foreignUlid('tax_id')->nullable()->comment('Tax id')->after('sale_id');
            $table->foreignUlid('discount_id')->nullable()->comment('Discount id')->after('tax_id');

            // Add foreign key constraints back
            $table->foreign('tax_id')->references('id')->on('taxes')->onDelete('set null')->onUpdate('cascade');
            $table->foreign('discount_id')->references('id')->on('discounts')->onDelete('set null')->onUpdate('cascade');
        });
    }
};
