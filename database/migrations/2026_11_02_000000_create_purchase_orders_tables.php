<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('company_id')->constrained('companies');
            $table->foreignUlid('outlet_id')->constrained('outlets');
            $table->foreignUlid('supplier_id')->constrained('suppliers');
            $table->string('number', 50);
            $table->string('status', 30)->default('draft');
            $table->date('expected_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignUlid('created_by_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->foreignUlid('issued_by_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->timestamp('issued_at')->nullable();
            $table->foreignUlid('cancelled_by_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();

            $table->unique(['outlet_id', 'number']);
            $table->index(['outlet_id', 'status']);
        });

        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('purchase_order_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('inventory_id')->constrained('inventories');
            $table->string('name', 255);
            $table->decimal('ordered_quantity', 16, 3);
            $table->decimal('unit_cost', 16, 4);
            $table->timestamps();

            $table->unique(['purchase_order_id', 'inventory_id']);
        });

        Schema::create('purchase_order_receipts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('purchase_order_id')->constrained()->cascadeOnDelete();
            $table->uuid('submission_token')->unique();
            $table->foreignUlid('received_by_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->timestamp('received_at');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_order_receipt_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('purchase_order_receipt_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('purchase_order_item_id')->constrained()->cascadeOnDelete();
            $table->decimal('received_quantity', 16, 3);
            $table->foreignUlid('inventory_transaction_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique('inventory_transaction_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_receipt_items');
        Schema::dropIfExists('purchase_order_receipts');
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
    }
};
