<?php

use App\Models\Inventory;
use App\Models\InventoryOutlet;
use App\Models\Item;
use App\Services\DataChangeEventService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The item form edits one low stock threshold for the whole item and pushes it
 * onto every inventory_outlet row behind it. That used to be a single
 * query-builder update(), which skipped InventoryOutletObserver and the
 * tracked-model sync behind it, so POS devices never heard about the new
 * threshold. Each pivot is saved as a model now, and a threshold-only save
 * must not drag the stored quantities along with it.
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
        $table->string('outlet_id')->nullable();
        $table->string('type')->nullable();
        $table->decimal('quantity', 15, 3)->nullable();
        $table->decimal('stock_after', 15, 3)->nullable();
        $table->timestamp('performed_at')->nullable();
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

function lowStockThresholdPivot(string $inventoryId, string $outletId, float $quantity = 0, ?float $threshold = null): void
{
    Inventory::forceCreate(['id' => $inventoryId, 'name' => $inventoryId, 'current_quantity' => $quantity]);

    InventoryOutlet::forceCreate([
        'inventory_id' => $inventoryId,
        'outlet_id' => $outletId,
        'current_quantity' => $quantity,
        'low_stock_threshold' => $threshold,
    ]);
}

it('saves every inventory outlet of the item as a model so the observer fires', function () {
    lowStockThresholdPivot('inv-item', 'outlet-1', 4);
    lowStockThresholdPivot('inv-variant', 'outlet-2', 6);

    $item = new Item([
        'inventory_id' => 'inv-item',
        'variant_option_json' => [['id' => 'v1', 'name' => 'Large', 'inventory_id' => 'inv-variant']],
    ]);

    $this->dispatched = [];
    $item->applyLowStockThreshold(3);

    expect(collect($this->dispatched)->filter(fn (array $event) => $event === ['InventoryOutlet', 'updated'])->count())
        ->toBe(2)
        ->and(
            InventoryOutlet::query()->orderBy('inventory_id')->pluck('low_stock_threshold', 'inventory_id')->map(fn ($value) => (float) $value)->all()
        )->toBe(['inv-item' => 3.0, 'inv-variant' => 3.0]);
});

it('lets eloquent stamp updated_at on the saved outlets', function () {
    lowStockThresholdPivot('inv-stamp', 'outlet-1');

    $before = now()->subDay();
    InventoryOutlet::query()->update(['updated_at' => $before]);

    $item = new Item(['inventory_id' => 'inv-stamp']);
    $item->applyLowStockThreshold(8);

    expect(InventoryOutlet::query()->first()->updated_at->greaterThan($before))->toBeTrue();
});

it('keeps the stored quantities when only the threshold changes', function () {
    // The pivot has drifted away from the ledger: a threshold-only save must
    // not quietly rewrite the quantity (or re-sum the parent inventory) for it.
    lowStockThresholdPivot('inv-drift', 'outlet-1', 9);

    DB::table('inventory_transactions')->insert([
        'id' => 'txn-1',
        'inventory_id' => 'inv-drift',
        'outlet_id' => 'outlet-1',
        'type' => 'in',
        'quantity' => 2,
        'stock_after' => 2,
        'performed_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $item = new Item(['inventory_id' => 'inv-drift']);
    $item->applyLowStockThreshold(1);

    $pivot = InventoryOutlet::query()->first();

    expect((float) $pivot->low_stock_threshold)->toBe(1.0)
        ->and((float) $pivot->current_quantity)->toBe(9.0)
        ->and((float) Inventory::find('inv-drift')->current_quantity)->toBe(9.0);
});

it('stores a null threshold as zero on every outlet', function () {
    lowStockThresholdPivot('inv-null', 'outlet-1', 0, 5);
    lowStockThresholdPivot('inv-null-2', 'outlet-2', 0, 5);

    $item = new Item([
        'inventory_id' => 'inv-null',
        'variant_option_json' => [['id' => 'v1', 'name' => 'Small', 'inventory_id' => 'inv-null-2']],
    ]);
    $item->applyLowStockThreshold(null);

    expect(InventoryOutlet::query()->pluck('low_stock_threshold')->map(fn ($value) => (float) $value)->all())
        ->toBe([0.0, 0.0]);
});

it('does nothing when the item has no inventories', function () {
    lowStockThresholdPivot('inv-other', 'outlet-1', 0, 5);

    (new Item)->applyLowStockThreshold(2);

    expect((float) InventoryOutlet::query()->value('low_stock_threshold'))->toBe(5.0);
});
