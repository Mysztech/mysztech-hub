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
        Schema::table('inventory_transactions', function (Blueprint $table) {
            // Speeds up looking up the latest transaction for an inventory/outlet
            // pair (used by InventoryOutletObserver and the sync/recalculate commands).
            $table->index(
                ['inventory_id', 'outlet_id', 'performed_at'],
                'inventory_transactions_pivot_lookup_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventory_transactions', function (Blueprint $table) {
            $table->dropIndex('inventory_transactions_pivot_lookup_index');
        });
    }
};
