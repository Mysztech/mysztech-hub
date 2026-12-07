<?php

use App\Enums\ReceiptStatusEnum;
use App\Filament\Customer\Widgets\ReceiptsListTable;
use App\Filament\Customer\Widgets\SalesByPaymentTypeTable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('receipts');
    Schema::dropIfExists('outlet_payment_type');
    Schema::dropIfExists('payment_types');
    Schema::dropIfExists('outlets');

    Schema::create('outlets', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name');
        $table->timestamps();
    });

    Schema::create('payment_types', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name');
        $table->timestamps();
    });

    Schema::create('outlet_payment_type', function (Blueprint $table) {
        $table->string('outlet_id');
        $table->string('payment_type_id');
        $table->timestamps();
    });

    Schema::create('receipts', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('outlet_id')->nullable();
        $table->string('receipt_status');
        $table->string('payment_type')->nullable();
        $table->text('split_amount')->nullable();
        $table->decimal('payable_amount', 20, 2)->default(0);
        $table->decimal('net_sale', 20, 2)->default(0);
        $table->string('staff_id')->nullable();
        $table->string('order_option_id')->nullable();
        $table->string('pos_device_id')->nullable();
        $table->string('customer_id')->nullable();
        $table->timestamps();
    });

    DB::table('outlets')->insert([
        ['id' => 'outlet-a', 'name' => 'Outlet A', 'created_at' => now(), 'updated_at' => now()],
        ['id' => 'outlet-b', 'name' => 'Outlet B', 'created_at' => now(), 'updated_at' => now()],
    ]);

    DB::table('payment_types')->insert([
        ['id' => 'pt-cash', 'name' => 'Cash', 'created_at' => now(), 'updated_at' => now()],
        ['id' => 'pt-card', 'name' => 'Card', 'created_at' => now(), 'updated_at' => now()],
        ['id' => 'pt-qr', 'name' => 'QR Pay', 'created_at' => now(), 'updated_at' => now()],
    ]);

    DB::table('outlet_payment_type')->insert([
        ['outlet_id' => 'outlet-a', 'payment_type_id' => 'pt-cash'],
        ['outlet_id' => 'outlet-a', 'payment_type_id' => 'pt-card'],
        ['outlet_id' => 'outlet-b', 'payment_type_id' => 'pt-qr'],
    ]);
});

afterEach(function () {
    Schema::dropIfExists('receipts');
    Schema::dropIfExists('outlet_payment_type');
    Schema::dropIfExists('payment_types');
    Schema::dropIfExists('outlets');
});

function salesByPaymentTypeReceipt(string $id, string $paymentType, ReceiptStatusEnum $status, float $amount): array
{
    return [
        'id' => $id,
        'outlet_id' => 'outlet-a',
        'receipt_status' => (string) $status->value,
        'payment_type' => $paymentType,
        'payable_amount' => $amount,
        'net_sale' => $amount,
        'created_at' => '2026-01-15 10:00:00',
        'updated_at' => '2026-01-15 10:00:00',
    ];
}

test('the receipt filter selects the requested payment type', function () {
    DB::table('receipts')->insert([
        salesByPaymentTypeReceipt('r1', 'Cash', ReceiptStatusEnum::Normal(), 100),
        salesByPaymentTypeReceipt('r2', 'Card', ReceiptStatusEnum::Normal(), 50),
    ]);

    $filters = ['filterPeriod' => '15/01/2026 - 15/01/2026'];

    expect(ReceiptsListTable::generateQuery($filters)->count())->toBe(2)
        ->and(ReceiptsListTable::generateQuery($filters + ['filterPaymentType' => 'Cash'])->pluck('id')->all())
        ->toBe(['r1']);
});

test('it lists every payment type, including ones without sales in the period', function () {
    DB::table('receipts')->insert([
        salesByPaymentTypeReceipt('r1', 'Cash', ReceiptStatusEnum::Normal(), 100),
        salesByPaymentTypeReceipt('r2', 'Cash', ReceiptStatusEnum::Refunded(), 20),
    ]);

    $rows = SalesByPaymentTypeTable::generateQuery(['filterPeriod' => '15/01/2026 - 15/01/2026'])
        ->keyBy('name');

    expect($rows->keys()->all())->toBe(['Card', 'Cash', 'QR Pay'])
        ->and($rows['Cash']['payment_transactions'])->toBe(1)
        ->and((float) $rows['Cash']['payment_amount'])->toBe(100.0)
        ->and($rows['Cash']['refund_transactions'])->toBe(1)
        ->and((float) $rows['Cash']['refund_amount'])->toBe(20.0)
        ->and($rows['Card']['payment_transactions'])->toBe(0)
        ->and((float) $rows['Card']['payment_amount'])->toBe(0.0)
        ->and($rows['QR Pay']['payment_transactions'])->toBe(0);
});

test('it only adds unsold payment types of the filtered outlets', function () {
    $rows = SalesByPaymentTypeTable::generateQuery([
        'filterPeriod' => '15/01/2026 - 15/01/2026',
        'filterOutlet' => ['outlet-a'],
    ]);

    expect($rows->pluck('name')->all())->toBe(['Card', 'Cash']);
});
