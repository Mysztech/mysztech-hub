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
        Schema::table('receipts', function (Blueprint $table) {
            $table->decimal('cash', 20, 2)->change();
            $table->decimal('total_discount', 20, 2)->change();
            $table->decimal('payable_amount', 20, 2)->change();
            $table->decimal('cost', 20, 2)->change();
            $table->decimal('gross_sale', 20, 2)->change();
            $table->decimal('net_sale', 20, 2)->change();
            $table->decimal('total_collected', 20, 2)->change();
            $table->decimal('gross_profit', 20, 2)->change();
            $table->decimal('total_taxes', 20, 2)->nullable()->change();
            $table->decimal('adjusted_price', 20, 2)->nullable()->change();
            $table->decimal('total_cash_rounding', 20, 2)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            // Reverting back to default decimal precision (8,2)
            $table->decimal('cash', 8, 2)->change();
            $table->decimal('total_discount', 8, 2)->change();
            $table->decimal('payable_amount', 8, 2)->change();
            $table->decimal('cost', 8, 2)->change();
            $table->decimal('gross_sale', 8, 2)->change();
            $table->decimal('net_sale', 8, 2)->change();
            $table->decimal('total_collected', 8, 2)->change();
            $table->decimal('gross_profit', 8, 2)->change();
            $table->decimal('total_taxes', 8, 2)->nullable()->change();
            $table->decimal('adjusted_price', 8, 2)->nullable()->change();
            $table->decimal('total_cash_rounding', 8, 2)->nullable()->change();
        });
    }
};
