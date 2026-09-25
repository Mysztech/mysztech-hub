<?php

use App\Models\Inventory;
use App\Models\InventoryOutlet;
use App\Models\Item;
use App\Services\DataChangeEventService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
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
 * The same holds for the rows enabling inventory tracking *creates* -- the
 * inventory and one inventory_outlet per outlet, quantity 0 -- which is why the
 * threshold only ever seemed to arrive after the first stock-in (the one write
 * the POS made itself). InventoryOutletObserver::created() and
 * InventoryObserver::created() queue those, and because a row created and then
 * updated in the same request shares one queue slot, the device gets a single
 * push carrying the final threshold.
 *
 * Writes are wrapped in DB::transaction() the way the real callers are (both
 * panels are registered with Filament's databaseTransactions(), and
 * PendingChangesService writes in a transaction): the queue is flushed after
 * commit, so that transaction is the window several writes to one row collapse
 * in.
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
    // [model class basename, event, outlet id, threshold, quantity].
    $this->dispatched = [];
    $spy = Mockery::mock(DataChangeEventService::class);
    $spy->shouldReceive('dispatchDataChangeEvent')->andReturnUsing(function ($model, string $event) {
        $this->dispatched[] = [
            class_basename($model),
            $event,
            $model->outlet_id ?? null,
            isset($model->low_stock_threshold) ? (float) $model->low_stock_threshold : null,
            isset($model->current_quantity) ? (float) $model->current_quantity : null,
        ];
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

/**
 * Every push of a given model, as [event, outlet id, threshold, quantity],
 * ordered by outlet so the expectation does not depend on write order.
 */
function thresholdBroadcastPushesOf(array $dispatched, string $model): array
{
    return collect($dispatched)
        ->filter(fn (array $entry) => $entry[0] === $model)
        ->map(fn (array $entry) => array_slice($entry, 1))
        ->sortBy(fn (array $entry) => (string) $entry[1])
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
    DB::transaction(fn () => $item->applyLowStockThreshold(3));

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

it('pushes an inventory outlet created by enabling tracking, with the threshold set in the same save', function () {
    // What the item form does when Inventory Tracking is switched on:
    // Inventory::createFromItem() creates the inventory and attaches every
    // outlet of the item (quantity 0, no stock-in yet), then afterSave()
    // applies the one threshold the form carries to those fresh pivots.
    $item = new Item([
        'inventory_id' => 'inv-enabled',
        'variant_option_json' => [['id' => 'v1', 'name' => 'Large', 'inventory_id' => 'inv-enabled-large']],
    ]);

    thresholdBroadcastInFilamentRequest();
    $this->dispatched = [];

    DB::transaction(function () use ($item) {
        foreach (['inv-enabled', 'inv-enabled-large'] as $inventoryId) {
            $inventory = Inventory::forceCreate(['id' => $inventoryId, 'name' => $inventoryId]);
            $inventory->outlets()->syncWithoutDetaching(['outlet-1', 'outlet-2']);
        }

        $item->applyLowStockThreshold(3);
    });

    // One push per pivot -- not a 'created' and then an 'updated' for the same
    // row -- and it carries the threshold the same save applied.
    expect(thresholdBroadcastPushesOf($this->dispatched, 'InventoryOutlet'))->toBe([
        ['created', 'outlet-1', 3.0, 0.0],
        ['created', 'outlet-1', 3.0, 0.0],
        ['created', 'outlet-2', 3.0, 0.0],
        ['created', 'outlet-2', 3.0, 0.0],
    ]);
});

it('pushes the inventory created by enabling tracking, once, on a Filament request', function () {
    // The device needs the parent inventory too, or the inventory_outlet rows
    // above point at something it has never heard of.
    thresholdBroadcastInFilamentRequest();
    $this->dispatched = [];

    DB::transaction(function () {
        $inventory = Inventory::forceCreate(['id' => 'inv-parent', 'name' => 'inv-parent']);
        $inventory->outlets()->syncWithoutDetaching(['outlet-1']);
        $inventory->update(['name' => 'inv-parent renamed']);
    });

    expect(thresholdBroadcastPushesOf($this->dispatched, 'Inventory'))
        ->toBe([['created', null, null, 0.0]]);
});

it('broadcasts a later threshold edit on a tracked item that never had a stock-in', function () {
    // Tracking was enabled in an earlier request, so the pivots exist at
    // quantity 0; editing only the threshold now is a plain update.
    thresholdBroadcastPivot('inv-nostock', 'outlet-1', 0);
    thresholdBroadcastPivot('inv-nostock-large', 'outlet-2', 0);

    $item = new Item([
        'inventory_id' => 'inv-nostock',
        'variant_option_json' => [['id' => 'v1', 'name' => 'Large', 'inventory_id' => 'inv-nostock-large']],
    ]);

    thresholdBroadcastInFilamentRequest();
    $this->dispatched = [];

    DB::transaction(fn () => $item->applyLowStockThreshold(2));

    expect(thresholdBroadcastPushesOf($this->dispatched, 'InventoryOutlet'))->toBe([
        ['updated', 'outlet-1', 2.0, 0.0],
        ['updated', 'outlet-2', 2.0, 0.0],
    ]);
});

it('does not broadcast a created pivot twice outside a Filament request', function () {
    // Outside Filament the tracked-model listener queues the new pivot as well
    // as the observer; both have to land in the same queue slot.
    $this->dispatched = [];

    DB::transaction(function () {
        $inventory = Inventory::forceCreate(['id' => 'inv-api', 'name' => 'inv-api']);
        $inventory->outlets()->syncWithoutDetaching(['outlet-1', 'outlet-2']);
    });

    expect(thresholdBroadcastPushesOf($this->dispatched, 'InventoryOutlet'))->toBe([
        ['created', 'outlet-1', null, 0.0],
        ['created', 'outlet-2', null, 0.0],
    ])->and(thresholdBroadcastPushesOf($this->dispatched, 'Inventory'))
        ->toBe([['created', null, null, 0.0]]);
});
