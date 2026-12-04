<?php

use App\Enums\ReceiptStatusEnum;
use App\Filament\Customer\Pages\SalesByItem;
use App\Filament\Exports\SalesByItemExporter;
use App\Models\Item;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    // Children first: receipt_items points at both of the other two tables.
    Schema::dropIfExists('receipt_items');
    Schema::dropIfExists('receipts');
    Schema::dropIfExists('items');
    Schema::dropIfExists('categories');

    Schema::create('categories', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name');
    });

    Schema::create('items', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name');
        $table->string('sku')->nullable();
        $table->string('category_id')->nullable();
        $table->string('sold_by')->nullable();
        $table->decimal('cost', 20, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('receipts', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('receipt_status');
        $table->string('outlet_id')->nullable();
        $table->string('staff_id')->nullable();
        $table->string('order_option_id')->nullable();
        $table->string('pos_device_id')->nullable();
        $table->timestamps();
    });

    Schema::create('receipt_items', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('receipt_id')->nullable();
        $table->string('item_id')->nullable();
        $table->text('variants')->nullable();
        $table->decimal('cost', 20, 2)->nullable();
        $table->decimal('quantity', 20, 3)->default(0);
        $table->decimal('price', 20, 2)->default(0);
        $table->decimal('gross_amount', 20, 2)->default(0);
        $table->decimal('total_discount', 20, 2)->default(0);
        $table->decimal('total_tax', 20, 2)->default(0);
        $table->decimal('net_sale', 20, 2)->default(0);
        $table->boolean('is_refunded')->default(false);
        $table->timestamps();
    });
});

afterEach(function () {
    Schema::dropIfExists('receipt_items');
    Schema::dropIfExists('receipts');
    Schema::dropIfExists('items');
    Schema::dropIfExists('categories');
});

/**
 * One receipt in the reporting period, in the given status.
 */
function salesByItemReceipt(string $id, string $status): array
{
    return [
        'id' => $id,
        'receipt_status' => (string) $status,
        'created_at' => '2026-01-15 10:00:00',
        'updated_at' => '2026-01-15 10:00:00',
    ];
}

/**
 * One sold line, priced so every money column of the report has something to sum.
 */
function salesByItemLine(string $id, ?string $receiptId, string $itemId, float $quantity, float $amount, bool $refunded = false): array
{
    return [
        'id' => $id,
        'receipt_id' => $receiptId,
        'item_id' => $itemId,
        'quantity' => $quantity,
        'price' => $amount,
        'gross_amount' => $amount,
        'total_discount' => 1,
        'total_tax' => 2,
        'net_sale' => $amount - 1,
        'is_refunded' => $refunded,
        'created_at' => '2026-01-15 10:00:00',
        'updated_at' => '2026-01-15 10:00:00',
    ];
}

$period = ['filterPeriod' => '15/01/2026 - 15/01/2026'];

test('cancelled receipts are left out of the sales by item totals', function () use ($period) {
    DB::table('items')->insert([
        ['id' => 'item-a', 'name' => 'Coffee', 'cost' => 2, 'created_at' => now(), 'updated_at' => now()],
    ]);

    DB::table('receipts')->insert([
        salesByItemReceipt('receipt-normal', ReceiptStatusEnum::Normal()->value),
        salesByItemReceipt('receipt-refunded', ReceiptStatusEnum::Refunded()->value),
        salesByItemReceipt('receipt-cancelled', ReceiptStatusEnum::Cancelled()->value),
    ]);

    DB::table('receipt_items')->insert([
        salesByItemLine('line-normal', 'receipt-normal', 'item-a', 3, 30),
        salesByItemLine('line-refunded', 'receipt-refunded', 'item-a', 1, 10, refunded: true),
        // The bug: this line kept counting after its receipt was cancelled.
        salesByItemLine('line-cancelled', 'receipt-cancelled', 'item-a', 7, 70),
    ]);

    $item = SalesByItem::generateQuery($period)->sole();

    expect((float) $item->report_quantity)->toBe(3.0)
        ->and((float) $item->report_gross_sales)->toBe(30.0)
        ->and((float) $item->report_discounts)->toBe(1.0)
        ->and((float) $item->report_net_sales)->toBe(29.0)
        ->and((float) $item->report_taxes)->toBe(2.0)
        ->and((float) $item->report_refunds)->toBe(10.0);
});

test('an item only ever sold on a cancelled receipt drops out of the report', function () use ($period) {
    DB::table('items')->insert([
        ['id' => 'item-a', 'name' => 'Coffee', 'cost' => 2, 'created_at' => now(), 'updated_at' => now()],
        ['id' => 'item-b', 'name' => 'Voided only', 'cost' => 2, 'created_at' => now(), 'updated_at' => now()],
    ]);

    DB::table('receipts')->insert([
        salesByItemReceipt('receipt-normal', ReceiptStatusEnum::Normal()->value),
        salesByItemReceipt('receipt-cancelled', ReceiptStatusEnum::Cancelled()->value),
    ]);

    DB::table('receipt_items')->insert([
        salesByItemLine('line-normal', 'receipt-normal', 'item-a', 3, 30),
        salesByItemLine('line-cancelled', 'receipt-cancelled', 'item-b', 7, 70),
    ]);

    expect(SalesByItem::generateQuery($period)->get()->pluck('report_name')->all())->toBe(['Coffee']);
});

test('a receipt item with no receipt at all is still reported', function () use ($period) {
    DB::table('items')->insert([
        ['id' => 'item-a', 'name' => 'Coffee', 'cost' => 2, 'created_at' => now(), 'updated_at' => now()],
    ]);

    DB::table('receipt_items')->insert([
        salesByItemLine('line-orphan', null, 'item-a', 4, 40),
    ]);

    $item = SalesByItem::generateQuery($period)->sole();

    expect($item->id)->toBe('line-orphan')
        ->and((float) $item->report_gross_sales)->toBe(40.0);
});

test('the export of the report leaves cancelled receipts out too', function () use ($period) {
    DB::table('items')->insert([
        ['id' => 'item-a', 'name' => 'Coffee', 'cost' => 2, 'created_at' => now(), 'updated_at' => now()],
        ['id' => 'item-b', 'name' => 'Voided only', 'cost' => 2, 'created_at' => now(), 'updated_at' => now()],
    ]);

    DB::table('receipts')->insert([
        salesByItemReceipt('receipt-normal', ReceiptStatusEnum::Normal()->value),
        salesByItemReceipt('receipt-cancelled', ReceiptStatusEnum::Cancelled()->value),
    ]);

    DB::table('receipt_items')->insert([
        salesByItemLine('line-normal', 'receipt-normal', 'item-a', 3, 30),
        salesByItemLine('line-cancelled', 'receipt-cancelled', 'item-a', 7, 70),
        salesByItemLine('line-cancelled-b', 'receipt-cancelled', 'item-b', 7, 70),
    ]);

    $exported = SalesByItemExporter::queryForFilters(Item::query(), $period)->get();

    expect($exported->pluck('report_name')->all())->toBe(['Coffee'])
        ->and((float) $exported->first()->report_quantity)->toBe(3.0)
        ->and((float) $exported->first()->report_gross_sales)->toBe(30.0);
});

test('the report and export show each variant separately and keep simple items', function () use ($period) {
    DB::table('items')->insert([
        ['id' => 'item-a', 'name' => 'Coffee', 'cost' => 9, 'created_at' => now(), 'updated_at' => now()],
        ['id' => 'item-b', 'name' => 'Tea', 'cost' => 2, 'created_at' => now(), 'updated_at' => now()],
    ]);
    DB::table('receipts')->insert([
        salesByItemReceipt('receipt-normal', ReceiptStatusEnum::Normal()->value),
        salesByItemReceipt('receipt-refunded', ReceiptStatusEnum::Refunded()->value),
        salesByItemReceipt('receipt-cancelled', ReceiptStatusEnum::Cancelled()->value),
    ]);
    $line = fn ($id, $receipt, $item, $name, $quantity, $amount, $cost, $refunded = false) => array_merge(
        salesByItemLine($id, $receipt, $item, $quantity, $amount, $refunded),
        ['variants' => $name === null ? null : json_encode(['name' => $name]), 'cost' => $cost],
    );
    DB::table('receipt_items')->insert([
        $line('small-1', 'receipt-normal', 'item-a', 'Small', 2, 20, 3),
        $line('small-2', 'receipt-normal', 'item-a', 'Small', 1, 10, 3),
        $line('large-1', 'receipt-normal', 'item-a', 'Large', 1, 15, 5),
        $line('refund-1', 'receipt-refunded', 'item-a', 'Small', 1, 10, 3, true),
        $line('cancel-1', 'receipt-cancelled', 'item-a', 'Small', 5, 50, 3),
        $line('tea-1', 'receipt-normal', 'item-b', null, 1, 8, null),
    ]);

    $rows = SalesByItem::reportQuery($period)->get()->keyBy('report_name');
    $export = SalesByItemExporter::reportRecords(['filterData' => $period])->keyBy('report_name');

    expect($rows->keys()->sort()->values()->all())->toBe(['Coffee Large', 'Coffee Small', 'Tea'])
        ->and((float) $rows['Coffee Small']->report_quantity)->toBe(3.0)
        ->and((float) $rows['Coffee Small']->report_gross_sales)->toBe(30.0)
        ->and((float) $rows['Coffee Small']->report_refunds)->toBe(10.0)
        ->and((float) $rows['Coffee Small']->report_cost)->toBe(9.0)
        ->and((float) $rows['Coffee Large']->report_gross_sales)->toBe(15.0)
        ->and((float) $rows['Tea']->report_cost)->toBe(2.0)
        ->and($export->keys()->sort()->values()->all())->toBe(['Coffee Large', 'Coffee Small', 'Tea'])
        ->and((float) $export['Coffee Small']->report_quantity)->toBe(3.0);
});
