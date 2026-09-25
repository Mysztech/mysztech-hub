<?php

use App\Models\Inventory;
use App\Models\InventoryOutlet;
use App\Models\InventoryTransaction;
use App\Services\DataChangeEventService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stock movements write inventory_outlet.current_quantity through
 * Inventory::outlets(). That write must fire InventoryOutlet model events, or
 * the tracked-model sync (DataSyncServiceProvider) never broadcasts it and POS
 * devices keep the old quantity until their next manual sync.
 *
 * Runs on throwaway tables, and skips when the real ones exist so it cannot
 * write rows into a migrated database.
 */
beforeEach(function () {
    $tables = ['outlets', 'inventories', 'inventory_outlet', 'inventory_transactions'];

    if (collect($tables)->contains(fn (string $table) => Schema::hasTable($table))) {
        $this->markTestSkipped('Real inventory tables exist; this test only runs against throwaway tables.');
    }

    // Only joined by the observers' sum('inventory_outlet.current_quantity').
    Schema::create('outlets', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name')->nullable();
        $table->timestamps();
    });

    Schema::create('inventories', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name')->nullable();
        $table->string('company_id')->nullable();
        $table->decimal('current_quantity', 15, 3)->default(0);
        $table->decimal('average_cost', 15, 4)->nullable();
        $table->decimal('selling_price', 15, 4)->nullable();
        $table->decimal('last_cost', 15, 4)->nullable();
        $table->string('created_by_id')->nullable();
        $table->string('updated_by_id')->nullable();
        $table->string('category_id')->nullable();
        $table->boolean('is_enabled')->default(true);
        $table->string('barcode')->nullable();
        $table->string('sku')->nullable();
        $table->timestamps();
    });

    Schema::create('inventory_outlet', function (Blueprint $table) {
        $table->string('inventory_id');
        $table->string('outlet_id');
        $table->decimal('current_quantity', 15, 3)->default(0);
        $table->decimal('low_stock_threshold', 15, 3)->nullable();
        $table->timestamp('low_stock_notified_at')->nullable();
        $table->boolean('is_enabled')->default(true);
        $table->timestamps();
        $table->unique(['inventory_id', 'outlet_id']);
    });

    Schema::create('inventory_transactions', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('inventory_id')->nullable();
        $table->string('company_id')->nullable();
        $table->string('outlet_id')->nullable();
        $table->string('type')->nullable();
        $table->string('reason')->nullable();
        $table->decimal('quantity', 15, 3)->nullable();
        $table->decimal('counted_quantity', 15, 3)->nullable();
        $table->decimal('difference_quantity', 15, 3)->nullable();
        $table->decimal('unit_cost', 15, 4)->nullable();
        $table->decimal('total_cost', 15, 4)->nullable();
        $table->string('supplier_id')->nullable();
        $table->string('performed_by_id')->nullable();
        $table->timestamp('performed_at')->nullable();
        $table->text('notes')->nullable();
        $table->decimal('stock_after', 15, 3)->nullable();
        $table->string('name')->nullable();
        $table->timestamps();
    });

    // Stand in for the broadcaster and record what the tracked-model pipeline
    // hands it, as [model class basename, event].
    $this->dispatched = [];
    $spy = Mockery::mock(DataChangeEventService::class);
    $spy->shouldReceive('dispatchDataChangeEvent')->andReturnUsing(function ($model, string $event) {
        $this->dispatched[] = [class_basename($model), $event];
    });
    app()->instance(DataChangeEventService::class, $spy);
});

afterEach(function () {
    foreach (['inventory_transactions', 'inventory_outlet', 'inventories', 'outlets'] as $table) {
        Schema::dropIfExists($table);
    }
});

it('uses the InventoryOutlet pivot model on Inventory::outlets()', function () {
    expect((new Inventory)->outlets()->getPivotClass())->toBe(InventoryOutlet::class);
});

it('broadcasts the inventory outlet pivot when stock is added', function () {
    $inventory = Inventory::forceCreate(['id' => 'inv-1', 'name' => 'Beans']);
    $inventory->outlets()->attach('outlet-1', ['current_quantity' => 0]);
    $this->dispatched = [];

    $inventory->transactions()->save(new InventoryTransaction([
        'outlet_id' => 'outlet-1',
        'type' => 'in',
        'counted_quantity' => 5,
        'difference_quantity' => 5,
        'performed_at' => now(),
    ]));

    expect($this->dispatched)
        ->toContain(['InventoryTransaction', 'created'])
        ->toContain(['InventoryOutlet', 'updated']);

    expect((float) InventoryOutlet::query()->where('inventory_id', 'inv-1')->value('current_quantity'))->toBe(5.0);
});

it('broadcasts a new inventory outlet pivot when an outlet is attached', function () {
    $inventory = Inventory::forceCreate(['id' => 'inv-2', 'name' => 'Milk']);

    $inventory->outlets()->syncWithoutDetaching(['outlet-1']);

    expect($this->dispatched)->toContain(['InventoryOutlet', 'created']);
});
