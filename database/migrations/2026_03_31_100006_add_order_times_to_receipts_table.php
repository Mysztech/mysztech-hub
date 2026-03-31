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
            $table->timestamp('order_start_time')->nullable()->after('table_name');
            $table->timestamp('order_end_time')->nullable()->after('order_start_time');
            $table->integer('duration')->nullable()->comment('Duration in seconds')->after('order_end_time');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropColumn(['order_start_time', 'order_end_time', 'duration']);
        });
    }
};
