<?php

use App\Enums\PermissionEnum;
use App\Enums\ReportTypeEnum;
use App\Enums\TransactionTypeEnum;
use App\Models\InventoryTransaction;
use App\Models\User;
use App\Services\Reports\ReportBuilder;
use App\Services\Reports\ReportFilterForm;
use App\Services\Reports\ReportRequestException;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

/*
 * The Create New Report form's Inventory history "type" filter used to offer 'in'/'out'/'adjustment'
 * options while inventory_transactions.type only ever stores TransactionTypeEnum's '1'/'2'/'3', so a
 * Stock Out (or Adjustment) export always failed with "Nothing matches these filters" even when
 * matching rows existed, though Stock In accidentally worked (see ReportFilterForm/InventoryTransactionResource
 * for the fix). This covers every type, with and without an Outlet filter.
 *
 * Runs on a throwaway SQLite schema, and skips when the real tables exist so it never touches a
 * migrated database.
 */

beforeEach(function () {
    if (DB::getDriverName() !== 'sqlite' || Schema::hasTable('inventory_transactions')) {
        $this->markTestSkipped('Needs an empty SQLite database.');
    }

    (require database_path('migrations/2024_05_21_181138_create_permission_tables.php'))->up();
    (require database_path('migrations/2025_11_11_022842_create_deleted_models_table.php'))->up();
    (require database_path('migrations/2026_05_17_000000_create_deleted_pivots_table.php'))->up();

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name')->nullable();
        $table->string('email')->nullable();
        $table->string('password')->nullable();
        $table->timestamps();
    });
    (require database_path('migrations/2026_09_21_100000_create_reports_table.php'))->up();
    (require database_path('migrations/2026_09_22_000000_add_data_export_columns_to_reports_table.php'))->up();

    Schema::create('staff', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('company_id')->nullable();
        $table->timestamps();
    });
    Schema::create('outlets', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name')->nullable();
        $table->timestamps();
    });
    Schema::create('inventory_transactions', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('inventory_id')->nullable();
        $table->string('outlet_id')->nullable();
        $table->string('supplier_id')->nullable();
        $table->string('performed_by_id')->nullable();
        $table->string('name')->nullable();
        $table->string('type')->nullable();
        $table->string('reason')->nullable();
        $table->decimal('quantity', 16, 3)->nullable();
        $table->decimal('counted_quantity', 16, 3)->nullable();
        $table->decimal('difference_quantity', 16, 3)->nullable();
        $table->decimal('unit_cost', 16, 4)->nullable();
        $table->decimal('total_cost', 16, 4)->nullable();
        $table->decimal('stock_after', 16, 3)->nullable();
        $table->timestamp('performed_at')->nullable();
        $table->text('notes')->nullable();
        $table->timestamps();
    });

    $this->companyId = (string) Str::ulid();
    $this->outletId = (string) Str::ulid();

    DB::table('outlets')->insert(['id' => $this->outletId, 'name' => 'GD MART', 'created_at' => now(), 'updated_at' => now()]);

    $this->user = User::forceCreate(['name' => 'Manager', 'email' => 'manager@example.test', 'password' => 'x']);
    DB::table('staff')->insert(['id' => (string) Str::ulid(), 'user_id' => $this->user->id, 'company_id' => $this->companyId]);

    Permission::create(['name' => PermissionEnum::ManageInventory()->value, 'guard_name' => 'web']);
    $this->user->givePermissionTo(PermissionEnum::ManageInventory()->value);

    Filament::setCurrentPanel(Filament::getPanel('customer'));
    auth()->setUser($this->user);

    Queue::fake();
});

afterEach(function () {
    auth()->forgetGuards();
    Schema::dropAllTables();
});

function makeExportableTransaction(string $outletId, TransactionTypeEnum $type): InventoryTransaction
{
    return InventoryTransaction::forceCreate([
        'id' => (string) Str::ulid(),
        'outlet_id' => $outletId,
        'name' => 'Item',
        'type' => $type,
        'quantity' => 10,
        'stock_after' => 10,
        'performed_at' => now(),
    ]);
}

it('offers the transaction type enum values in the Create New Report inventory history filter', function () {
    $method = new ReflectionMethod(ReportFilterForm::class, 'inventoryHistoryFilters');
    $fields = $method->invoke(null);

    $typeField = collect($fields)->first(fn ($field) => method_exists($field, 'getName') && $field->getName() === 'type');

    expect($typeField)->not->toBeNull()
        ->and($typeField->getOptions())->toBe(TransactionTypeEnum::toArray())
        ->and($typeField->getOptions())->not->toHaveKey('in')
        ->and($typeField->getOptions())->not->toHaveKey('out')
        ->and($typeField->getOptions())->not->toHaveKey('adjustment');
});

it('creates a Stock In inventory history report', function () {
    makeExportableTransaction($this->outletId, TransactionTypeEnum::In());

    $report = ReportBuilder::create(ReportTypeEnum::InventoryHistory, $this->user, ['type' => TransactionTypeEnum::In()->value]);

    expect($report->filters['total_rows'])->toBe(1);
});

it('creates a Stock Out inventory history report, which used to fail with the string-based type filter', function () {
    makeExportableTransaction($this->outletId, TransactionTypeEnum::Out());

    $report = ReportBuilder::create(ReportTypeEnum::InventoryHistory, $this->user, ['type' => TransactionTypeEnum::Out()->value]);

    expect($report->filters['total_rows'])->toBe(1);
});

it('creates a Stock Adjustment inventory history report', function () {
    makeExportableTransaction($this->outletId, TransactionTypeEnum::Adjustment());

    $report = ReportBuilder::create(ReportTypeEnum::InventoryHistory, $this->user, ['type' => TransactionTypeEnum::Adjustment()->value]);

    expect($report->filters['total_rows'])->toBe(1);
});

it('creates a Stock Out inventory history report scoped to one outlet, matching the original bug report', function () {
    $otherOutletId = (string) Str::ulid();
    DB::table('outlets')->insert(['id' => $otherOutletId, 'name' => 'Other Outlet', 'created_at' => now(), 'updated_at' => now()]);

    makeExportableTransaction($this->outletId, TransactionTypeEnum::Out());
    makeExportableTransaction($otherOutletId, TransactionTypeEnum::Out());

    $report = ReportBuilder::create(ReportTypeEnum::InventoryHistory, $this->user, [
        'type' => TransactionTypeEnum::Out()->value,
        'outlet_ids' => [$this->outletId],
    ]);

    expect($report->filters['total_rows'])->toBe(1);
});

it('refuses a Stock Out report when nothing matches the filters', function () {
    makeExportableTransaction($this->outletId, TransactionTypeEnum::In());

    expect(fn () => ReportBuilder::create(ReportTypeEnum::InventoryHistory, $this->user, ['type' => TransactionTypeEnum::Out()->value]))
        ->toThrow(ReportRequestException::class, 'Nothing matches these filters');
});
