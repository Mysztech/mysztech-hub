<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->decimal('net_profit', 10, 2)->default(0)->after('gross_profit')->comment('Final profit after all expenses');
            $table->decimal('rounding_up', 10, 2)->default(0)->after('net_profit')->comment('Rounding up amount');
            $table->decimal('rounding_down', 10, 2)->default(0)->after('rounding_up')->comment('Rounding down amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropColumn(['net_profit', 'rounding_up', 'rounding_down']);
        });
    }
};
