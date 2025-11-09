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
        Schema::table('tables', function (Blueprint $table) {
            // Drop existing foreign key constraints
            $table->dropForeign(['staff_id']);
            $table->dropForeign(['customer_id']);
            $table->dropForeign(['sale_id']);
            $table->dropForeign(['predefined_order_id']);

            // Add new foreign key constraints with nullOnDelete
            $table->foreign('staff_id')
                ->references('id')
                ->on('staff')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('customer_id')
                ->references('id')
                ->on('customers')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('sale_id')
                ->references('id')
                ->on('sales')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('predefined_order_id')
                ->references('id')
                ->on('predefined_orders')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tables', function (Blueprint $table) {
            // Drop the new foreign key constraints
            $table->dropForeign(['staff_id']);
            $table->dropForeign(['customer_id']);
            $table->dropForeign(['sale_id']);
            $table->dropForeign(['predefined_order_id']);

            // Restore the original foreign key constraints
            $table->foreign('staff_id')
                ->references('id')
                ->on('staff')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('customer_id')
                ->references('id')
                ->on('customers')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('sale_id')
                ->references('id')
                ->on('sales')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('predefined_order_id')
                ->references('id')
                ->on('predefined_orders')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }
};
