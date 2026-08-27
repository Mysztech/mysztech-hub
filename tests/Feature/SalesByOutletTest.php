<?php

use App\Enums\ReceiptStatusEnum;
use App\Filament\Customer\Pages\SalesByOutlet;
use App\Filament\Exports\SalesByOutletExporter;
use App\Models\Outlet;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('receipts');
    Schema::dropIfExists('outlets');

    Schema::create('outlets', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name');
        $table->timestamps();
    });

    Schema::create('receipts', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('outlet_id')->nullable();
        $table->unsignedTinyInteger('receipt_status');
        $table->decimal('gross_sale', 20, 2)->default(0);
        $table->decimal('payable_amount', 20, 2)->default(0);
        $table->decimal('total_discount', 20, 2)->default(0);
        $table->decimal('net_sale', 20, 2)->default(0);
        $table->decimal('total_taxes', 20, 2)->nullable();
        $table->string('staff_id')->nullable();
        $table->string('order_option_id')->nullable();
        $table->string('pos_device_id')->nullable();
        $table->string('customer_id')->nullable();
        $table->timestamps();
    });
});

afterEach(function () {
    Schema::dropIfExists('receipts');
    Schema::dropIfExists('outlets');
});

test('it aggregates the selected outlet and excludes cancelled or out-of-period receipts', function () {
    DB::table('outlets')->insert([
        ['id' => 'outlet-a', 'name' => 'Outlet A', 'created_at' => now(), 'updated_at' => now()],
        ['id' => 'outlet-b', 'name' => 'Outlet B', 'created_at' => now(), 'updated_at' => now()],
    ]);

    DB::table('receipts')->insert([
        receipt('normal-a', 'outlet-a', ReceiptStatusEnum::Normal()->value, '2026-01-15 10:00:00', 120, 105, 15, 105, 6),
        receipt('refunded-a', 'outlet-a', ReceiptStatusEnum::Refunded()->value, '2026-01-15 11:00:00', 50, 40, 0, 40, 2),
        receipt('cancelled-a', 'outlet-a', ReceiptStatusEnum::Cancelled()->value, '2026-01-15 12:00:00', 80, 70, 10, 70, 4),
        receipt('normal-b', 'outlet-b', ReceiptStatusEnum::Normal()->value, '2026-01-15 10:00:00', 200, 180, 20, 180, 9),
        receipt('old-a', 'outlet-a', ReceiptStatusEnum::Normal()->value, '2026-01-14 10:00:00', 999, 999, 0, 999, 0),
    ]);

    $filters = [
        'filterPeriod' => '15/01/2026 - 15/01/2026',
        'filterOutlet' => ['outlet-a'],
    ];

    $row = SalesByOutlet::generateQuery($filters)->sole();

    expect($row->id)->toBe('outlet-a')
        ->and((float) $row->gross_sale_amount)->toBe(120.0)
        ->and((float) $row->refund_amount)->toBe(40.0)
        ->and((float) $row->discount_amount)->toBe(15.0)
        ->and((float) $row->net_sale_amount)->toBe(105.0)
        ->and((float) $row->tax_amount)->toBe(6.0)
        ->and((float) $row->payable_amount)->toBe(105.0)
        ->and($row->receipts_count)->toBe(2);
});

test('it uses one grouped receipt aggregate query and keeps outlets without sales', function () {
    DB::table('outlets')->insert([
        ['id' => 'outlet-a', 'name' => 'Outlet A', 'created_at' => now(), 'updated_at' => now()],
        ['id' => 'outlet-b', 'name' => 'Outlet B', 'created_at' => now(), 'updated_at' => now()],
    ]);

    DB::table('receipts')->insert([
        receipt('normal-a', 'outlet-a', ReceiptStatusEnum::Normal()->value, '2026-01-15 10:00:00', 120, 105, 15, 105, 6),
    ]);

    $query = SalesByOutlet::generateQuery([
        'filterPeriod' => '15/01/2026 - 15/01/2026',
    ]);
    $rows = $query->get()->keyBy('id');

    expect($query->toSql())
        ->toContain('left join')
        ->toContain('group by')
        ->and(substr_count($query->toSql(), 'from "receipts"'))->toBe(1)
        ->and((float) $rows['outlet-b']->gross_sale_amount)->toBe(0.0)
        ->and((int) $rows['outlet-b']->receipts_count)->toBe(0);
});

test('the exporter reuses the report query and report permission route', function () {
    $filters = ['filterOutlet' => ['outlet-a']];
    session()->put(SalesByOutlet::getSharedFiltersSessionKey(), $filters);

    $pageQuery = SalesByOutlet::generateQuery($filters);
    $exportQuery = SalesByOutletExporter::modifyQuery(Outlet::query());

    expect($exportQuery->toSql())->toBe($pageQuery->toSql())
        ->and(normalizeBindings($exportQuery->getBindings()))->toBe(normalizeBindings($pageQuery->getBindings()))
        ->and(config('permission-routes.permission_routes.web::view_sales_report'))
        ->toContain('filament.customer.pages.sales-by-outlet');
});

function receipt(
    string $id,
    string $outletId,
    int $status,
    string $createdAt,
    float $grossSale,
    float $payableAmount,
    float $discount,
    float $netSale,
    float $tax,
): array {
    return [
        'id' => $id,
        'outlet_id' => $outletId,
        'receipt_status' => $status,
        'gross_sale' => $grossSale,
        'payable_amount' => $payableAmount,
        'total_discount' => $discount,
        'net_sale' => $netSale,
        'total_taxes' => $tax,
        'created_at' => $createdAt,
        'updated_at' => $createdAt,
    ];
}

function normalizeBindings(array $bindings): array
{
    return array_map(
        fn ($binding) => $binding instanceof DateTimeInterface ? $binding->format('Y-m-d H:i:s') : $binding,
        $bindings,
    );
}
