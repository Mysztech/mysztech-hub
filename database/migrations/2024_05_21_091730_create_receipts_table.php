<?php

use App\Enums\PaymentTypeCategoryEnum;
use App\Enums\ReceiptStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('receipts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('outlet_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade')->comment('Outlet id');
            $table->foreignUlid('shift_id')->nullable()->constrained()->onDelete('cascade')->onUpdate('cascade');
            // OnDelete, make the column null
            $table->foreignUlid('ordered_by_staff_id')->nullable()->constrained('staff')->onDelete('set null')->onUpdate('cascade')->comment('Staff id who take the order');
            $table->string('ordered_by_staff_name')->nullable()->comment('Staff name who take the order');
            $table->foreignUlid('staff_id')->nullable()->constrained('staff')->onDelete('set null')->onUpdate('cascade')->comment('Staff id who charge the order');
            $table->string('staff_name')->nullable()->comment('Staff name who charge the order');
            $table->string('customer_name')->nullable()->comment('Customer’s name');
            $table->decimal('cash')->comment('Received cash');
            $table->string('refunded_receipt_id')->nullable()->comment('Receipt id');
            $table->string('payment_type')->nullable()->comment('Payment type name');
            $table->string('order_option')->nullable()->comment('Order Option’s name');
            $table->enum('receipt_status', ReceiptStatusEnum::toValues())->comment('Receipt status enum')->default(ReceiptStatusEnum::Normal()->value);
            $table->decimal('total_discount')->comment('Discount amount');
            $table->integer('tax_percentage')->comment('Tax percentage');
            $table->decimal('payable_amount')->comment('Receipt’s grand total');
            $table->decimal('cost');
            $table->decimal('gross_sale')->comment('Total unit * Original sale price');
            $table->decimal('net_sale')->comment('gross sales - discount');
            $table->decimal('total_collected')->comment('gross profit - tax');
            $table->decimal('gross_profit');
            $table->string('pos_device_name')->nullable();
            $table->foreignUlid('pos_device_id')->nullable()->constrained()->onDelete('set null')->onUpdate('cascade');
            $table->string('open_order_name')->nullable();
            $table->decimal('total_taxes')->nullable();
            $table->decimal('adjusted_price')->nullable();
            $table->decimal('total_cash_rounding')->nullable();
            // 'remarks',
            $table->text('remarks')->nullable();
            // 'running_number',
            $table->string('running_number')->nullable();
            // 'is_change_payment_type',
            $table->boolean('is_change_payment_type')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('receipts');
    }
};
