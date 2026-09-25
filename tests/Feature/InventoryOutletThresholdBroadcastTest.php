<?php

use App\Models\Inventory;
use App\Models\InventoryOutlet;
use App\Models\Item;
use App\Services\DataChangeEventService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Schema;

/**
 * Editing the low stock threshold on the HUB has to reach the POS devices of
 * every affected outlet, exactly like a quantity change does.
 *
 * The threshold is bulk-applied to the inventory_outlet pivots from the item
 * form, which runs inside a Filament request -- and DataSyncServiceProvider's
 * tracked-model listeners deliberately bail out on those, leaving
 * FilamentDataSyncProvider to broadcast only the record the page itself edits
 * (the Item). The pivots behind it were therefore never pushed, so POS devices
 * kept the old threshold until a full resync. InventoryOutletObserver::updated()
 * closes that gap by queueing the pivot itself.
 *
 * Runs on throwaway tables, and skips when the real ones exist so it cannot
 * write rows into a migrated database.
 */
beforeEach(function () {
    $tables = ['outlets', 'inventories', 'inventory_outlet', 'inventory_transactions'];

    if (collect($tables)->contains(fn (string $table) => Schema::hasTable($table))) {
        $this->markTestSkipped('Real inventory tables exist; this test only runs against throwaway tables.');
    }

    // Only joined by the observer's sum('inventory_outlet.current_quantity').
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
        $table->boolean('is_enabled')->default(true);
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
        $table->string('outlet_id')->nullable();
        $table->string('type')->nullable();
        $table->decimal('quantity', 15, 3)->nullable();
        $table->decimal('stock_after', 15, 3)->nullable();
        $table->timestamp('performed_at')->nullable();
        $table->timestamps();
    });

    // Stand in for the broadcaster and record what it is handed, as
    // [model class basename, event, outlet id].
    $this->dispatched = [];
    $spy = Mockery::mock(DataChangeEventService::class);
    $spy->shouldReceive('dispatchDataChangeEvent')->andReturnUsing(function ($model, string $event) {
        $this->dispatched[] = [class_basename($model), $event, $model->outlet_id ?? null];
    });
    app()->instance(DataChangeEventService::class, $spy);
});

afterEach(function () {
    foreach (['inventory_transactions', 'inventory_outlet', 'inventories', 'outlets'] as $table) {
        Schema::dropIfExists($table);
    }
});

function thresholdBroadcastPivot(string $inventoryId, string $outletId, float $quantity = 0, ?float $threshold = null): InventoryOutlet
{
    Inventory::forceCreate(['id' => $inventoryId, 'name' => $inventoryId, 'current_quantity' => $quantity]);

    return InventoryOutlet::forceCreate([
        'inventory_id' => $inventoryId,
        'outlet_id' => $outletId,
        'current_quantity' => $quantity,
        'low_stock_threshold' => $threshold,
    ]);
}

/**
 * Make the current request look like the Filament panel one the item form is
 * saved from, which is what silences the tracked-model listeners.
 */
function thresholdBroadcastInFilamentRequest(): void
{
    $route = (new Route(['POST'], '/livewire/update', []))
        ->name('filament.customer.resources.items.edit');

    $request = Request::create('/livewire/update', 'POST');
    $request->setRouteResolver(fn () => $route);

    app()->instance('request', $request);
}

function thresholdBroadcastsFor(array $dispatched): array
{
    return collect($dispatched)
        ->filter(fn (array $entry) => $entry[0] === 'InventoryOutlet' && $entry[1] === 'updated')
        ->pluck(2)
        ->sort()
        ->values()
        ->all();
}

it('broadcasts the pivot when only the low stock threshold changes', function () {
    $pivot = thresholdBroadcastPivot('inv-single', 'outlet-1', 4, 1);
    $this->dispatched = [];

    $pivot->low_stock_threshold = 7;
    $pivot->save();

    expect(thresholdBroadcastsFor($this->dispatched))->toBe(['outlet-1'])
        ->and((float) InventoryOutlet::query()->value('low_stock_threshold'))->toBe(7.0);
});

it('broadcasts a threshold-only change made from a Filament request', function () {
    // The listeners in DataSyncServiceProvider skip Filament requests, so
    // without the observer this is exactly the case that reached no device.
    $pivot = thresholdBroadcastPivot('inv-filament', 'outlet-1', 4, 1);
    thresholdBroadcastInFilamentRequest();
    $this->dispatched = [];

    $pivot->low_stock_threshold = 2;
    $pivot->save();

    expect(thresholdBroadcastsFor($this->dispatched))->toBe(['outlet-1']);
});

it('broadcasts once per outlet when the item form bulk-applies a threshold', function () {
    thresholdBroadcastPivot('inv-item', 'outlet-1', 4);
    thresholdBroadcastPivot('inv-variant', 'outlet-2', 6);

    $item = new Item([
        'inventory_id' => 'inv-item',
        'variant_option_json' => [['id' => 'v1', 'name' => 'Large', 'inventory_id' => 'inv-variant']],
    ]);

    thresholdBroadcastInFilamentRequest();
    $this->dispatched = [];

    $item->applyLowStockThreshold(3);

    expect(thresholdBroadcastsFor($this->dispatched))->toBe(['outlet-1', 'outlet-2']);
});

it('does not broadcast the same pivot twice outside a Filament request', function () {
    // Here both the tracked-model listener and the observer queue the pivot;
    // the shared debounce has to collapse them into one push.
    thresholdBroadcastPivot('inv-once', 'outlet-1', 4);

    $item = new Item(['inventory_id' => 'inv-once']);

    $this->dispatched = [];
    $item->applyLowStockThreshold(3);

    expect(thresholdBroadcastsFor($this->dispatched))->toBe(['outlet-1']);
});

it('still broadcasts a quantity change', function () {
    $pivot = thresholdBroadcastPivot('inv-qty', 'outlet-1', 4, 1);
    $this->dispatched = [];

    $pivot->current_quantity = 9;
    $pivot->save();

    expect(thresholdBroadcastsFor($this->dispatched))->toBe(['outlet-1'])
        ->and((float) InventoryOutlet::query()->value('current_quantity'))->toBe(9.0);
});

it('broadcasts nothing when the threshold is saved unchanged', function () {
    $pivot = thresholdBroadcastPivot('inv-noop', 'outlet-1', 4, 5);
    $this->dispatched = [];

    $pivot->low_stock_threshold = 5;
    $pivot->save();

    expect(thresholdBroadcastsFor($this->dispatched))->toBe([]);
});
