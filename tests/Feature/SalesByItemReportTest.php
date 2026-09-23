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

/**
 * @return array<string, float>
 */
function salesByItemTotals(Item $item): array
{
    $sold = $item->receiptItems->where('is_refunded', false);

    return [
        'quantity' => (float) $sold->sum('quantity'),
        'gross_sales' => (float) $sold->sum('gross_amount'),
        'discounts' => (float) $sold->sum('total_discount'),
        'net_sales' => (float) $sold->sum('net_sale'),
        'taxes' => (float) $sold->sum('total_tax'),
        'refunds' => (float) $item->receiptItems->where('is_refunded', true)->sum('price'),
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

    expect($item->receiptItems->pluck('id')->all())
        ->not->toContain('line-cancelled')
        ->and(salesByItemTotals($item))->toBe([
            'quantity' => 3.0,
            'gross_sales' => 30.0,
            'discounts' => 1.0,
            'net_sales' => 29.0,
            'taxes' => 2.0,
            'refunds' => 10.0,
        ]);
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

    expect(SalesByItem::generateQuery($period)->pluck('id')->all())->toBe(['item-a']);
});

test('a receipt item with no receipt at all is still reported', function () use ($period) {
    DB::table('items')->insert([
        ['id' => 'item-a', 'name' => 'Coffee', 'cost' => 2, 'created_at' => now(), 'updated_at' => now()],
    ]);

    DB::table('receipt_items')->insert([
        salesByItemLine('line-orphan', null, 'item-a', 4, 40),
    ]);

    $item = SalesByItem::generateQuery($period)->sole();

    expect($item->receiptItems->pluck('id')->all())->toBe(['line-orphan'])
        ->and(salesByItemTotals($item)['gross_sales'])->toBe(40.0);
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

    expect($exported->pluck('id')->all())->toBe(['item-a'])
        ->and($exported->first()->receiptItems->pluck('id')->all())->toBe(['line-normal'])
        ->and(salesByItemTotals($exported->first())['quantity'])->toBe(3.0);
});
