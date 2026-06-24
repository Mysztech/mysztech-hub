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
            // Composite index for date range queries with status
            $table->index(['created_at', 'receipt_status'], 'receipts_created_status_index');
            
            // Individual indexes for filter columns
            $table->index('outlet_id', 'receipts_outlet_id_index');
            $table->index('staff_id', 'receipts_staff_id_index');
            $table->index('order_option_id', 'receipts_order_option_id_index');
            $table->index('pos_device_id', 'receipts_pos_device_id_index');
            $table->index('customer_id', 'receipts_customer_id_index');
            
            // Index for date-based queries
            $table->index('created_at', 'receipts_created_at_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropIndex('receipts_created_status_index');
            $table->dropIndex('receipts_outlet_id_index');
            $table->dropIndex('receipts_staff_id_index');
            $table->dropIndex('receipts_order_option_id_index');
            $table->dropIndex('receipts_pos_device_id_index');
            $table->dropIndex('receipts_customer_id_index');
            $table->dropIndex('receipts_created_at_index');
        });
    }
};
