<?php

use App\Filament\Customer\Pages\SalesByModifier;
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
        $table->text('modifiers')->nullable();
        $table->decimal('quantity', 20, 3);
        $table->boolean('is_refunded')->default(false);
        $table->timestamps();
    });
});

afterEach(function () {
    Schema::dropIfExists('receipt_items');
    Schema::dropIfExists('receipts');
    Schema::dropIfExists('outlets');
});

test('modifier sales use selected option prices and respect report filters and company scope', function () {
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
    $modifiers = json_encode([
        ['name' => 'Extras', 'modifier_options' => [['name' => 'Cheese', 'price' => 1.5], ['name' => 'Egg', 'price' => 2]]],
        ['name' => 'Sauce', 'modifier_options' => [['name' => 'Cheese', 'price' => 0.5]]],
    ]);
    $line = fn ($id, $receipt, $refunded = false, $date = '2026-01-15 10:00:00') => [
        'id' => $id, 'receipt_id' => $receipt, 'modifiers' => $modifiers,
        'quantity' => 2, 'is_refunded' => $refunded, 'created_at' => $date, 'updated_at' => $date,
    ];
    DB::table('receipt_items')->insert([
        $line('1', 'sale'), $line('2', 'sale'), $line('3', 'refund', true),
        $line('4', 'cancel'), $line('5', 'other'), $line('6', 'staff'),
        $line('7', 'sale', false, '2026-01-14 10:00:00'),
    ]);

    $filters = ['filterPeriod' => '15/01/2026 - 15/01/2026', 'filterStaff' => ['staff-a']];
    $rows = SalesByModifier::generateQuery($filters, 'company-a')->get();
    $extras = $rows->first(fn ($row) => $row->modifier_name === 'Extras' && $row->option_name === 'Cheese');

    expect($rows)->toHaveCount(3)
        ->and($rows->pluck('id')->unique())->toHaveCount(3)
        ->and((float) $extras->quantity)->toBe(4.0)
        ->and((float) $extras->gross_sales)->toBe(6.0)
        ->and(SalesByModifier::generateQuery($filters, null)->get())->toHaveCount(0)
        ->and(config('permission-routes.permission_routes.web::view_sales_report'))->toContain('filament.customer.pages.sales-by-modifier');
});
