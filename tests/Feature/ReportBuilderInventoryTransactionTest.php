<?php

use App\Enums\TransactionTypeEnum;
use App\Filament\Customer\Resources\InventoryTransactions\Exports\InventoryTransactionExporter;
use App\Models\InventoryTransaction;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/*
 * Reproduces the "operator does not exist: character varying = integer" error from the Reports
 * page: inventory_transactions.type is a varchar, but Livewire's form state serializes the
 * numeric-looking "type" select options ('1'/'2'/'3') as PHP integers, so an uncast filter value
 * reaching InventoryTransactionExporter::queryForFilters() made the query ReportBuilder::create()
 * runs at getCountForPagination() fail on Postgres. This drives the exporter's query exactly the
 * way ReportBuilder does, with an int type value, to prove it no longer throws.
 */

beforeEach(function () {
    Schema::dropIfExists('inventory_transactions');
    Schema::dropIfExists('outlets');

    Schema::create('outlets', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name');
        $table->timestamps();
    });

    Schema::create('inventory_transactions', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('outlet_id')->nullable();
        $table->string('name')->nullable();
        $table->string('type');
        $table->decimal('quantity', 16, 3)->nullable();
        $table->decimal('stock_after', 16, 3)->nullable();
        $table->timestamp('performed_at')->nullable();
        $table->timestamps();
    });
});

afterEach(function () {
    Schema::dropIfExists('inventory_transactions');
    Schema::dropIfExists('outlets');
});

function inventoryTransactionReportRow(string $outletId, TransactionTypeEnum $type): void
{
    DB::table('inventory_transactions')->insert([
        'id' => (string) Str::uuid(),
        'outlet_id' => $outletId,
        'name' => 'Item',
        'type' => (string) $type->value,
        'quantity' => 10,
        'stock_after' => 10,
        'performed_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

it('counts a Stock Out report query when the type filter arrives as an integer, with outlet ids applied', function () {
    DB::table('outlets')->insert(['id' => 'outlet-a', 'name' => 'Outlet A', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('outlets')->insert(['id' => 'outlet-b', 'name' => 'Outlet B', 'created_at' => now(), 'updated_at' => now()]);

    inventoryTransactionReportRow('outlet-a', TransactionTypeEnum::Out());
    inventoryTransactionReportRow('outlet-b', TransactionTypeEnum::Out());

    $query = InventoryTransactionExporter::queryForFilters(InventoryTransaction::query(), [
        // Simulates Livewire coercing the numeric-looking select option into a PHP int.
        'type' => (int) TransactionTypeEnum::Out()->value,
        'outlet_ids' => ['outlet-a'],
    ]);

    expect($query->toBase()->getCountForPagination())->toBe(1);
});

it('counts Stock In and Stock Adjustment report queries when the type filter arrives as an integer', function () {
    inventoryTransactionReportRow('outlet-a', TransactionTypeEnum::In());
    inventoryTransactionReportRow('outlet-a', TransactionTypeEnum::Adjustment());

    DB::table('outlets')->insert(['id' => 'outlet-a', 'name' => 'Outlet A', 'created_at' => now(), 'updated_at' => now()]);

    $inQuery = InventoryTransactionExporter::queryForFilters(InventoryTransaction::query(), [
        'type' => (int) TransactionTypeEnum::In()->value,
    ]);
    $adjustmentQuery = InventoryTransactionExporter::queryForFilters(InventoryTransaction::query(), [
        'type' => (int) TransactionTypeEnum::Adjustment()->value,
    ]);

    expect($inQuery->toBase()->getCountForPagination())->toBe(1)
        ->and($adjustmentQuery->toBase()->getCountForPagination())->toBe(1);
});
