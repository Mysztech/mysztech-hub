<?php

use App\Enums\PermissionEnum;
use App\Enums\TransactionTypeEnum;
use App\Filament\Customer\Resources\InventoryTransactions\Pages\ListInventoryTransactions;
use App\Models\InventoryTransaction;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

/*
 * The list page's type filter used to offer 'in'/'out'/'adjustment' options while
 * inventory_transactions.type only ever stores TransactionTypeEnum's '1'/'2'/'3', so filtering by
 * Stock Out (or Adjustment) always came back empty. The filter now builds its options from the enum.
 *
 * Runs on a throwaway SQLite schema, and skips when the real tables exist so it never touches a
 * migrated database.
 */

beforeEach(function () {
    if (DB::getDriverName() !== 'sqlite' || Schema::hasTable('inventory_transactions')) {
        $this->markTestSkipped('Needs an empty SQLite database.');
    }

    (require database_path('migrations/2024_05_21_181138_create_permission_tables.php'))->up();

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name')->nullable();
        $table->string('email')->nullable();
        $table->string('password')->nullable();
        $table->timestamps();
    });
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
    Schema::create('suppliers', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name')->nullable();
        $table->timestamps();
    });
    Schema::create('inventories', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name')->nullable();
        $table->string('barcode')->nullable();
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

    $this->user = User::forceCreate(['name' => 'Manager', 'email' => 'manager@example.test', 'password' => 'x']);

    foreach ([PermissionEnum::AccessBackOffice()->value, PermissionEnum::ManageInventory()->value] as $permission) {
        Permission::create(['name' => $permission, 'guard_name' => 'web']);
    }
    $this->user->givePermissionTo([PermissionEnum::AccessBackOffice()->value, PermissionEnum::ManageInventory()->value]);

    Filament::setCurrentPanel(Filament::getPanel('customer'));
    auth()->setUser($this->user);
});

afterEach(function () {
    auth()->forgetGuards();
    Schema::dropAllTables();
});

function makeListedInventoryTransaction(TransactionTypeEnum $type, string $name, ?string $reason = null): InventoryTransaction
{
    return InventoryTransaction::forceCreate([
        'id' => (string) Str::ulid(),
        'name' => $name,
        'type' => $type,
        'reason' => $reason,
        'quantity' => 10,
        'stock_after' => 10,
        'performed_at' => now(),
    ]);
}

it('offers the transaction type enum values as the list page type filter options', function () {
    $filter = Livewire::test(ListInventoryTransactions::class)->instance()->getTable()->getFilter('type');

    expect($filter)->not->toBeNull()
        ->and($filter->getOptions())->toBe(TransactionTypeEnum::toArray())
        ->and($filter->getOptions())->not->toHaveKey('in')
        ->and($filter->getOptions())->not->toHaveKey('out')
        ->and($filter->getOptions())->not->toHaveKey('adjustment');
});

it('only offers reasons recorded for the selected transaction type', function () {
    makeListedInventoryTransaction(TransactionTypeEnum::Adjustment(), 'Stock count', 'Stock Count');
    makeListedInventoryTransaction(TransactionTypeEnum::In(), 'Receiving', 'Receiving Item');
    makeListedInventoryTransaction(TransactionTypeEnum::In(), 'Refund', 'Item Refund');
    makeListedInventoryTransaction(TransactionTypeEnum::In(), 'Returned from Syad', 'Stock addition (VOID ORDER) from POS device Syad');
    makeListedInventoryTransaction(TransactionTypeEnum::In(), 'Returned from Nama Test', 'Stock addition (VOID ORDER) from POS device NAMA TEST');
    makeListedInventoryTransaction(TransactionTypeEnum::Out(), 'Damage', 'Damage');
    makeListedInventoryTransaction(TransactionTypeEnum::Out(), 'Lost', 'Lost');
    makeListedInventoryTransaction(TransactionTypeEnum::Out(), 'Return', 'Return');
    makeListedInventoryTransaction(TransactionTypeEnum::Out(), 'Expired', 'Expired');
    makeListedInventoryTransaction(TransactionTypeEnum::Out(), 'Internal use', 'Internal Use');
    makeListedInventoryTransaction(TransactionTypeEnum::Out(), 'Transfer', 'Internal Transfer');

    $component = Livewire::test(ListInventoryTransactions::class);
    $reasonField = fn () => $component->instance()
        ->getTableFiltersForm()
        ->getComponent('reason')
        ->getChildSchema()
        ->getComponent('value');

    expect($reasonField()->getOptions())->toBe([
        'Damage' => 'Damage',
        'Expired' => 'Expired',
        'Internal Transfer' => 'Internal Transfer',
        'Internal Use' => 'Internal Use',
        'Item Refund' => 'Item Refund',
        'Lost' => 'Lost',
        'Receiving Item' => 'Receiving Item',
        'Return' => 'Return',
        'RETURNED ITEM' => 'Returned Item',
        'Stock Count' => 'Stock Count',
    ]);

    $component->set('tableFilters.type.value', TransactionTypeEnum::In()->value);
    expect($reasonField()->getOptions())->toBe([
        'Item Refund' => 'Item Refund',
        'Receiving Item' => 'Receiving Item',
        'RETURNED ITEM' => 'Returned Item',
    ]);

    $component->set('tableFilters.type.value', TransactionTypeEnum::Out()->value);
    expect($reasonField()->getOptions())->toBe([
        'Damage' => 'Damage',
        'Expired' => 'Expired',
        'Internal Transfer' => 'Internal Transfer',
        'Internal Use' => 'Internal Use',
        'Lost' => 'Lost',
        'Return' => 'Return',
    ]);

    $component
        ->set('tableFilters.reason.value', 'Damage')
        ->set('tableFilters.type.value', TransactionTypeEnum::In()->value)
        ->assertSet('tableFilters.reason.value', null);
    expect($reasonField()->getOptions())->toBe([
        'Item Refund' => 'Item Refund',
        'Receiving Item' => 'Receiving Item',
    ]);

    $component->set('tableFilters.type.value', TransactionTypeEnum::Adjustment()->value);
    expect($reasonField()->getOptions())->toBe(['Stock Count' => 'Stock Count']);
});

it('labels POS void-order stock additions as returned items', function () {
    expect(InventoryTransactionResource::reasonLabel('Stock addition (VOID ORDER) from POS device MTS DEMO'))
        ->toBe('RETURNED ITEM');
});

it('filters returned items by the POS device embedded in their reason', function () {
    $syad = makeListedInventoryTransaction(TransactionTypeEnum::In(), 'Returned from Syad', 'Stock addition (VOID ORDER) from POS device Syad');
    $namaTest = makeListedInventoryTransaction(TransactionTypeEnum::In(), 'Returned from Nama Test', 'Stock addition (VOID ORDER) from POS device NAMA TEST');
    $other = makeListedInventoryTransaction(TransactionTypeEnum::In(), 'Receiving', 'Receiving Item');

    $component = Livewire::test(ListInventoryTransactions::class);
    $filter = $component->instance()->getTable()->getFilter('pos_device');

    expect($filter->getOptions())->toBe([
        'NAMA TEST' => 'NAMA TEST',
        'Syad' => 'Syad',
    ]);

    $component
        ->filterTable('pos_device', 'Syad')
        ->assertCanSeeTableRecords([$syad])
        ->assertCanNotSeeTableRecords([$namaTest, $other]);
});

it('filters inventory transactions by Stock In, Stock Out and Adjustment using the enum values', function () {
    $stockIn = makeListedInventoryTransaction(TransactionTypeEnum::In(), 'Stock In Row');
    $stockOut = makeListedInventoryTransaction(TransactionTypeEnum::Out(), 'Stock Out Row');
    $adjustment = makeListedInventoryTransaction(TransactionTypeEnum::Adjustment(), 'Adjustment Row');

    Livewire::test(ListInventoryTransactions::class)
        ->assertCountTableRecords(3)
        ->filterTable('type', TransactionTypeEnum::Out()->value)
        ->assertCanSeeTableRecords([$stockOut])
        ->assertCanNotSeeTableRecords([$stockIn, $adjustment])
        ->filterTable('type', TransactionTypeEnum::In()->value)
        ->assertCanSeeTableRecords([$stockIn])
        ->assertCanNotSeeTableRecords([$stockOut, $adjustment])
        ->filterTable('type', TransactionTypeEnum::Adjustment()->value)
        ->assertCanSeeTableRecords([$adjustment])
        ->assertCanNotSeeTableRecords([$stockIn, $stockOut])
        ->removeTableFilters()
        ->assertCountTableRecords(3);
});
