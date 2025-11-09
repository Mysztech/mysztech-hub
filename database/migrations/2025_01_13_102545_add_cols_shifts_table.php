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
        Schema::table('shifts', function (Blueprint $table) {
            $table->string('opened_by')->nullable()->after('id')->comment('Staff id');
            $table->string('closed_by')->nullable()->after('id')->comment('Staff id');
            $table->foreignUlid('pos_device_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade')->after('id');
            $table->decimal('cash_payments')->nullable()->after('opened_by');
            $table->decimal('cash_refunds')->nullable()->after('opened_by');
            $table->string('pos_device_name')->nullable()->after('opened_by');
            $table->json('sales_summary_json')->nullable()->after('opened_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shifts', function (Blueprint $table) {
            $table->string('user_id')->nullable()->after('id')->comment('Staff id');
            $table->dropColumn(['opened_by', 'cash_payments', 'cash_refunds', 'sales_summary_json', 'closed_by', 'pos_device_name']);
            $table->dropForeign(['pos_device_id']);
            $table->dropColumn('pos_device_id');
        });
    }
};
