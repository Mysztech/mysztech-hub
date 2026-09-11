<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('inventory_transactions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('inventory_id')->constrained('inventories')->cascadeOnDelete();
            $table->foreignUlid('company_id')->constrained('companies');
            $table->foreignUlid('outlet_id')->nullable()->constrained('outlets')->nullOnDelete();
            $table->foreignUlid('item_id')->constrained('items')->cascadeOnDelete();
            $table->foreignUlid('variant_id')->nullable()->constrained('variant_options')->nullOnDelete();

            // TransactionTypeEnum (Spatie\Enum) is backed by integers (In=1,
            // Out=2, Adjustment=3) and its Eloquent cast writes ->value on
            // save, so the app writes the raw integer, not the string label.
            // MySQL's enum column accepts an integer as a 1-based positional
            // index and silently stores/returns the matching string, so this
            // worked by accident there. Postgres has no such coercion for
            // the varchar+CHECK it compiles this to, so the stringified
            // integers must be accepted explicitly — CopyMysqlToPostgres
            // additionally normalizes them to the label on copy, but the
            // live app writes straight to this column too.
            $table->enum('type', ['in', 'out', 'adjustment', '1', '2', '3']);
            $table->string('reason')->nullable();

            $table->decimal('quantity', 16, 3);
            $table->decimal('counted_quantity', 16, 3)->nullable();
            $table->decimal('difference_quantity', 16, 3)->nullable();
            $table->decimal('unit_cost', 16, 4)->nullable();
            $table->decimal('total_cost', 16, 4)->nullable();

            $table->foreignUlid('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();

            $table->foreignUlid('performed_by_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->timestamp('performed_at')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['company_id', 'outlet_id', 'item_id', 'variant_id', 'performed_at'], 'inventory_transactions_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_transactions');
    }
};
