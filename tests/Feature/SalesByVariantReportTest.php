<?php

use App\Filament\Customer\Pages\SalesByVariant;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('receipt_items');
    Schema::dropIfExists('receipts');
    Schema::dropIfExists('outlets');
    Schema::create('outlets', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('company_id')->nullable();
    });
    Schema::create('receipts', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('outlet_id');
        $table->string('receipt_status');
        $table->string('staff_id')->nullable();
        $table->string('order_option_id')->nullable();
        $table->string('pos_device_id')->nullable();
        $table->string('customer_id')->nullable();
    });
    Schema::create('receipt_items', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('receipt_id');
        $table->string('item_id')->nullable();
        $table->string('name');
        $table->string('variants')->nullable();
        $table->decimal('quantity', 20, 3);
        $table->decimal('price', 20, 2);
        $table->decimal('gross_amount', 20, 2);
        $table->decimal('total_discount', 20, 2)->nullable();
        $table->decimal('net_sale', 20, 2);
        $table->decimal('total_tax', 20, 2)->nullable();
        $table->boolean('is_refunded')->default(false);
        $table->timestamps();
    });
});

afterEach(function () {
    Schema::dropIfExists('receipt_items');
    Schema::dropIfExists('receipts');
    Schema::dropIfExists('outlets');
});

test('variant sales are grouped and scoped to the company and report filters', function () {
    DB::table('outlets')->insert([
        ['id' => 'a', 'company_id' => 'company-a'],
        ['id' => 'b', 'company_id' => 'company-b'],
    ]);
    DB::table('receipts')->insert([
        ['id' => 'sale', 'outlet_id' => 'a', 'receipt_status' => '1', 'staff_id' => 'staff-a'],
        ['id' => 'refund', 'outlet_id' => 'a', 'receipt_status' => '2', 'staff_id' => 'staff-a'],
        ['id' => 'cancel', 'outlet_id' => 'a', 'receipt_status' => '3', 'staff_id' => 'staff-a'],
        ['id' => 'other', 'outlet_id' => 'b', 'receipt_status' => '1', 'staff_id' => 'staff-a'],
        ['id' => 'staff', 'outlet_id' => 'a', 'receipt_status' => '1', 'staff_id' => 'staff-b'],
    ]);
    $line = fn ($id, $receipt, $variant, $refunded = false, $date = '2026-01-15 10:00:00') => [
        'id' => $id, 'receipt_id' => $receipt, 'item_id' => 'coffee', 'name' => 'Coffee',
        'variants' => $variant === null ? null : json_encode(['name' => $variant]),
        'quantity' => 2, 'price' => 10, 'gross_amount' => 20, 'total_discount' => 2,
        'net_sale' => 18, 'total_tax' => 1, 'is_refunded' => $refunded,
        'created_at' => $date, 'updated_at' => $date,
    ];
    DB::table('receipt_items')->insert([
        $line('1', 'sale', 'Small'), $line('2', 'sale', 'Large'),
        $line('3', 'refund', 'Small', true), $line('4', 'cancel', 'Small'),
        $line('5', 'other', 'Small'), $line('6', 'staff', 'Small'),
        $line('7', 'sale', 'Small', false, '2026-01-14 10:00:00'),
        $line('8', 'sale', null),
    ]);

    $filters = ['filterPeriod' => '15/01/2026 - 15/01/2026', 'filterStaff' => ['staff-a']];
    $rows = SalesByVariant::generateQuery($filters, 'company-a')->get()->keyBy('variant_name');

    expect($rows)->toHaveCount(2)
        ->and((float) $rows['Small']->quantity)->toBe(2.0)
        ->and((float) $rows['Small']->gross_sales)->toBe(20.0)
        ->and((float) $rows['Small']->discounts)->toBe(2.0)
        ->and((float) $rows['Small']->net_sales)->toBe(18.0)
        ->and((float) $rows['Small']->taxes)->toBe(1.0)
        ->and((float) $rows['Small']->refunds)->toBe(10.0)
        ->and(SalesByVariant::generateQuery($filters, null)->count())->toBe(0)
        ->and(config('permission-routes.permission_routes.web::view_sales_report'))->toContain('filament.customer.pages.sales-by-variant');
});
