<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_order_receipts', function (Blueprint $table) {
            $table->foreignUlid('company_id')->nullable()->after('id')->constrained('companies')->nullOnDelete();
            $table->foreignUlid('outlet_id')->nullable()->after('company_id')->constrained('outlets')->nullOnDelete();
            $table->foreignUlid('supplier_id')->nullable()->after('outlet_id')->constrained('suppliers')->nullOnDelete();
            $table->foreignUlid('purchase_order_id')->nullable()->change();
        });

        Schema::table('purchase_order_receipt_items', function (Blueprint $table) {
            $table->foreignUlid('inventory_id')->nullable()->after('purchase_order_item_id')->constrained('inventories')->nullOnDelete();
            $table->foreignUlid('purchase_order_item_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('purchase_order_receipt_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('inventory_id');
        });

        Schema::table('purchase_order_receipts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
            $table->dropConstrainedForeignId('outlet_id');
            $table->dropConstrainedForeignId('company_id');
        });
    }
};
