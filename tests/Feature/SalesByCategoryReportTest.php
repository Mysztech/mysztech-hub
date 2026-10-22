<?php

use App\Enums\ReceiptStatusEnum;
use App\Filament\Customer\Pages\SalesByCategory;
use App\Filament\Exports\SalesByCategoryExporter;
use App\Models\Category;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    // Children first: receipt_items points at both of the other two tables.
    Schema::dropIfExists('receipt_items');
    Schema::dropIfExists('receipts');
    Schema::dropIfExists('categories');

    Schema::create('categories', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name');
        $table->string('company_id')->nullable();
        $table->timestamps();
    });

    Schema::create('receipts', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('receipt_status');
        $table->string('outlet_id')->nullable();
        $table->string('staff_id')->nullable();
        $table->string('order_option_id')->nullable();
        $table->string('pos_device_id')->nullable();
        $table->string('customer_id')->nullable();
        $table->timestamps();
    });

    Schema::create('receipt_items', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('receipt_id')->nullable();
        $table->string('category_id')->nullable();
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
    Schema::dropIfExists('categories');
});

function salesByCategoryReceipt(string $id, string $status, ?string $outletId = null): array
{
    return [
        'id' => $id,
        'receipt_status' => (string) $status,
        'outlet_id' => $outletId,
        'created_at' => '2026-01-15 10:00:00',
        'updated_at' => '2026-01-15 10:00:00',
    ];
}

function salesByCategoryLine(string $id, ?string $receiptId, string $categoryId, float $amount, bool $refunded = false): array
{
    return [
        'id' => $id,
        'receipt_id' => $receiptId,
        'category_id' => $categoryId,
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
function salesByCategoryTotals(Category $category): array
{
    return [
        'gross_sales' => (float) $category->gross_sale_amount,
        'refunds' => (float) $category->refund_amount,
        'discounts' => (float) $category->discount_amount,
        'net_sales' => (float) $category->net_sale_amount,
        'taxes' => (float) $category->tax_amount,
    ];
}

function salesByCategorySeed(): void
{
    DB::table('categories')->insert([
        ['id' => 'cat-a', 'name' => 'Drinks', 'created_at' => now(), 'updated_at' => now()],
    ]);

    DB::table('receipts')->insert([
        salesByCategoryReceipt('receipt-normal', ReceiptStatusEnum::Normal()->value, 'outlet-1'),
        salesByCategoryReceipt('receipt-refunded', ReceiptStatusEnum::Refunded()->value, 'outlet-1'),
        salesByCategoryReceipt('receipt-cancelled', ReceiptStatusEnum::Cancelled()->value, 'outlet-1'),
    ]);

    DB::table('receipt_items')->insert([
        salesByCategoryLine('line-normal', 'receipt-normal', 'cat-a', 30),
        salesByCategoryLine('line-refunded', 'receipt-refunded', 'cat-a', 10, refunded: true),
        // The bug: these lines kept counting after their receipt was cancelled.
        salesByCategoryLine('line-cancelled', 'receipt-cancelled', 'cat-a', 70),
        salesByCategoryLine('line-cancelled-refund', 'receipt-cancelled', 'cat-a', 5, refunded: true),
    ]);
}

$period = ['filterPeriod' => '15/01/2026 - 15/01/2026'];

$expected = [
    'gross_sales' => 30.0,
    'refunds' => 10.0,
    'discounts' => 1.0,
    'net_sales' => 29.0,
    'taxes' => 2.0,
];

test('cancelled receipts are left out of the sales by category totals', function () use ($period, $expected) {
    salesByCategorySeed();

    expect(salesByCategoryTotals(SalesByCategory::generateQuery($period)->sole()))->toBe($expected);
});

test('cancelled receipts are left out when filtering by outlet', function () use ($period, $expected) {
    salesByCategorySeed();

    DB::table('categories')->insert([
        ['id' => 'cat-b', 'name' => 'Voided only', 'created_at' => now(), 'updated_at' => now()],
    ]);
    DB::table('receipt_items')->insert([
        salesByCategoryLine('line-cancelled-b', 'receipt-cancelled', 'cat-b', 70),
    ]);

    $categories = SalesByCategory::generateQuery([...$period, 'filterOutlet' => ['outlet-1']])->get();

    expect($categories->pluck('id')->all())->toBe(['cat-a'])
        ->and(salesByCategoryTotals($categories->first()))->toBe($expected);
});

test('a receipt item with no receipt at all is still reported', function () use ($period) {
    DB::table('categories')->insert([
        ['id' => 'cat-a', 'name' => 'Drinks', 'created_at' => now(), 'updated_at' => now()],
    ]);
    DB::table('receipt_items')->insert([
        salesByCategoryLine('line-orphan', null, 'cat-a', 40),
    ]);

    expect(salesByCategoryTotals(SalesByCategory::generateQuery($period)->sole())['gross_sales'])->toBe(40.0);
});

test('the export of the category report leaves cancelled receipts out too', function () use ($period, $expected) {
    salesByCategorySeed();

    $exported = SalesByCategoryExporter::queryForFilters(Category::query(), $period)->sole();

    expect(salesByCategoryTotals($exported))->toBe($expected);
});

test('categories are listed by highest gross sales first, with no-sales categories last', function () use ($period) {
    DB::table('categories')->insert([
        ['id' => 'cat-none', 'name' => 'No sales', 'created_at' => now(), 'updated_at' => now()],
        ['id' => 'cat-low', 'name' => 'Low', 'created_at' => now(), 'updated_at' => now()],
        ['id' => 'cat-top', 'name' => 'Top', 'created_at' => now(), 'updated_at' => now()],
        ['id' => 'cat-mid', 'name' => 'Mid', 'created_at' => now(), 'updated_at' => now()],
    ]);
    DB::table('receipts')->insert([
        salesByCategoryReceipt('receipt-normal', ReceiptStatusEnum::Normal()->value),
    ]);
    DB::table('receipt_items')->insert([
        salesByCategoryLine('line-low', 'receipt-normal', 'cat-low', 5),
        salesByCategoryLine('line-top', 'receipt-normal', 'cat-top', 300),
        salesByCategoryLine('line-mid-1', 'receipt-normal', 'cat-mid', 40),
        salesByCategoryLine('line-mid-2', 'receipt-normal', 'cat-mid', 60),
    ]);

    expect(SalesByCategory::generateQuery($period)->pluck('id')->all())
        ->toBe(['cat-top', 'cat-mid', 'cat-low', 'cat-none']);
});
