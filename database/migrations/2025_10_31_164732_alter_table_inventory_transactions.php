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
        Schema::table('inventory_transactions', function (Blueprint $table) {
            $table->dropForeign('inventory_transactions_item_id_foreign');
            $table->dropForeign('inventory_transactions_variant_id_foreign');
            $table->dropForeign('inventory_transactions_outlet_id_foreign');
            $table->dropForeign('inventory_transactions_company_id_foreign');

            // Created with ->index() in 2025_10_07_000003, so it is a plain
            // index, not a unique constraint. MySQL emits DROP INDEX for both
            // and masked the mismatch; PostgreSQL emits DROP CONSTRAINT for
            // dropUnique() and fails.
            $table->dropIndex('inventory_transactions_lookup');

            // Drop columns
            $table->dropColumn([
                'item_id',
                'variant_id',
                'company_id',
                'outlet_id'
            ]);

            $table->foreignUlid('company_id')->constrained('companies');
            $table->foreignUlid('outlet_id')->nullable()->constrained('outlets')->nullOnDelete();
            $table->decimal('stock_after', 16, 4)->default(0)->after('quantity');

            $table->index(['company_id', 'outlet_id',  'performed_at'], 'inventory_transactions_lookup');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reverse the above changes
        Schema::table('inventory_transactions', function (Blueprint $table) {
            $table->dropColumn('stock_after');
            $table->foreignUlid('item_id')->constrained('items')->cascadeOnDelete();
            $table->foreignUlid('variant_id')->nullable()->constrained('variant_options')->nullOnDelete();

            $table->dropIndex('inventory_transactions_lookup');
            $table->index(['company_id', 'outlet_id', 'item_id', 'variant_id', 'performed_at'], 'inventory_transactions_lookup');
        });
    }
};
