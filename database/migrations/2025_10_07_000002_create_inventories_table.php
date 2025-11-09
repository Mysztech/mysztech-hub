<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('inventories', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('company_id')->constrained('companies');
            $table->foreignUlid('outlet_id')->nullable()->constrained('outlets')->nullOnDelete();
            $table->foreignUlid('item_id')->constrained('items')->cascadeOnDelete();
            $table->foreignUlid('variant_id')->nullable()->constrained('variant_options')->nullOnDelete();

            $table->decimal('current_quantity', 16, 3)->default(0);
            $table->decimal('committed_quantity', 16, 3)->default(0);
            $table->decimal('incoming_quantity', 16, 3)->default(0);
            $table->decimal('available_quantity', 16, 3)->storedAs('current_quantity - committed_quantity');

            $table->decimal('average_cost', 16, 4)->default(0);
            $table->decimal('last_cost', 16, 4)->default(0);

            $table->boolean('tracking_enabled')->default(true);
            $table->decimal('low_stock_threshold', 16, 3)->nullable();
            $table->timestamp('low_stock_notified_at')->nullable();

            $table->boolean('label_tracking_enabled')->default(false);

            $table->foreignUlid('default_supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();

            $table->foreignUlid('created_by_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->foreignUlid('updated_by_id')->nullable()->constrained('staff')->nullOnDelete();

            $table->timestamps();

            $table->unique(['company_id', 'outlet_id', 'item_id', 'variant_id'], 'inventories_unique_location_item');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventories');
    }
};
