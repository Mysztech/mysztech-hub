<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('online_orders', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('company_id')->nullable()->constrained()->nullOnDelete()->cascadeOnUpdate();
            $table->foreignUlid('outlet_id')->constrained()->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignUlid('customer_id')->nullable()->constrained()->nullOnDelete()->cascadeOnUpdate();
            $table->foreignUlid('sale_id')->nullable()->constrained()->nullOnDelete()->cascadeOnUpdate();
            $table->foreignUlid('receipt_id')->nullable()->constrained()->nullOnDelete()->cascadeOnUpdate();
            $table->string('order_number');
            $table->string('public_token', 64)->unique();
            $table->string('idempotency_key', 128)->unique();
            $table->string('source')->default('web');
            $table->string('status')->default('submitted');
            $table->string('payment_status')->default('unpaid');
            $table->string('payment_method')->default('pay_at_pickup');
            $table->string('fulfillment_type')->default('pickup');
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->string('customer_email')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamp('scheduled_for')->nullable();
            
            $table->decimal('subtotal', 20, 3)->default(0);
            $table->decimal('discount_amount', 20, 3)->default(0);
            $table->decimal('tax_amount', 20, 3)->default(0);
            $table->decimal('total_amount', 20, 3)->default(0);
            $table->json('fulfillment_snapshot')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->unique(['outlet_id', 'order_number']);
            $table->index(['outlet_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('online_orders');
    }
};
