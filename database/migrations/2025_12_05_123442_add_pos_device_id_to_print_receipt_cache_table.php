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
        Schema::table('print_receipt_cache', function (Blueprint $table) {
            // ULID, matching the rest of this table.
            $table->ulid('pos_device_id')->nullable()->after('printer_setting_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('print_receipt_cache', function (Blueprint $table) {
            $table->dropColumn('pos_device_id');
        });
    }
};
