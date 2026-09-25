<?php

use App\Models\Outlet;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\OutletSalesResetService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * sale_items.sale_id no longer has a foreign key, so nothing cascades from a
 * sale to its items and the delete paths do it themselves. These run on bare
 * SQLite with minimal tables (the real schema is Postgres-only) and skip on
 * any other database.
 */

beforeEach(function () {
    if (DB::getDriverName() !== 'sqlite') {
        $this->markTestSkipped('Uses minimal SQLite tables; the real schema is Postgres.');
    }

    $this->createdTables = [];

    $make = function (string $table, Closure $definition) {
        if (! Schema::hasTable($table)) {
            Schema::create($table, $definition);
            $this->createdTables[] = $table;
        }
    };

    $make('sales', function ($t) {
        $t->string('id')->primary();
        $t->string('outlet_id')->nullable();
        $t->string('staff_id')->nullable();
        $t->timestamps();
    });
    $make('sale_items', function ($t) {
        $t->string('id')->primary();
        $t->string('sale_id')->nullable();
        $t->timestamps();
    });
    $make('shifts', function ($t) {
        $t->string('id')->primary();
        $t->string('outlet_id')->nullable();
    });
    $make('cash_drawer_logs', function ($t) {
        $t->string('id')->primary();
        $t->string('shift_id')->nullable();
    });
    $make('print_receipt_cache', function ($t) {
        $t->string('id')->primary();
        $t->string('outlet_id')->nullable();
    });
    $make('deleted_sale_items', function ($t) {
        $t->string('id')->primary();
        $t->string('outlet_id')->nullable();
    });
    $make('receipts', function ($t) {
        $t->string('id')->primary();
        $t->string('outlet_id')->nullable();
    });
    $make('inventory_transactions', function ($t) {
        $t->string('id')->primary();
        $t->string('outlet_id')->nullable();
        $t->string('inventory_id')->nullable();
        $t->string('type')->nullable();
        $t->string('reason')->nullable();
        $t->decimal('stock_after')->nullable();
        $t->timestamp('performed_at')->nullable();
        $t->timestamps();
    });

    if (! Schema::hasTable('deleted_models')) {
        (require database_path('migrations/2025_11_11_022842_create_deleted_models_table.php'))->up();
        $this->createdTables[] = 'deleted_models';
    }
});

afterEach(function () {
    foreach ($this->createdTables ?? [] as $table) {
        Schema::dropIfExists($table);
    }
});

function seedSale(string $id, ?string $outletId, int $items): void
{
    DB::table('sales')->insert(['id' => $id, 'outlet_id' => $outletId]);

    for ($i = 1; $i <= $items; $i++) {
        DB::table('sale_items')->insert(['id' => "{$id}-item-{$i}", 'sale_id' => $id]);
    }
}

test('deleting a sale deletes its items and only its items', function () {
    seedSale('sale-a', null, 3);
    seedSale('sale-b', null, 2);

    Sale::withoutGlobalScopes()->findOrFail('sale-a')->delete();

    expect(DB::table('sales')->pluck('id')->all())->toBe(['sale-b'])
        ->and(DB::table('sale_items')->where('sale_id', 'sale-a')->count())->toBe(0)
        ->and(DB::table('sale_items')->where('sale_id', 'sale-b')->count())->toBe(2);
});

test('deleting a sale that has no items still works', function () {
    seedSale('sale-empty', null, 0);

    Sale::withoutGlobalScopes()->findOrFail('sale-empty')->delete();

    expect(DB::table('sales')->count())->toBe(0);
});

test('an item can exist before its sale does, and belongs to it once it arrives', function () {
    // The order a device can sync in: the item first, its sale second.
    DB::table('sale_items')->insert(['id' => 'early-item', 'sale_id' => 'late-sale']);
    DB::table('sales')->insert(['id' => 'late-sale']);

    expect(SaleItem::withoutGlobalScopes()->findOrFail('early-item')->sale_id)->toBe('late-sale');

    Sale::withoutGlobalScopes()->findOrFail('late-sale')->delete();

    expect(DB::table('sale_items')->count())->toBe(0);
});

test('deleting an outlet\'s sales deletes their items, and nothing of another outlet', function () {
    seedSale('a-1', 'outlet-a', 2);
    seedSale('a-2', 'outlet-a', 1);
    seedSale('b-1', 'outlet-b', 4);

    $counts = Sale::deleteAllForOutlet('outlet-a');

    expect($counts)->toBe(['sale_items' => 3, 'sales' => 2])
        ->and(DB::table('sales')->pluck('id')->all())->toBe(['b-1'])
        ->and(DB::table('sale_items')->count())->toBe(4);
});

test('the outlet sales reset deletes the items of the outlet\'s sales and reports them', function () {
    seedSale('a-1', 'outlet-a', 2);
    seedSale('b-1', 'outlet-b', 5);

    $outlet = new Outlet;
    $outlet->id = 'outlet-a';

    $service = new OutletSalesResetService;

    expect($service->preview($outlet))->toMatchArray(['sales' => 1, 'sale_items' => 2]);

    $result = $service->reset($outlet);

    expect($result)->toMatchArray(['sales' => 1, 'sale_items' => 2])
        ->and(DB::table('sale_items')->pluck('sale_id')->unique()->all())->toBe(['b-1'])
        ->and(DB::table('sale_items')->count())->toBe(5);
});

test('the migration that drops the foreign key does nothing on a database without it', function () {
    $migration = require database_path('migrations/2026_09_20_000002_drop_sale_items_sale_id_foreign_key.php');

    // Non-Postgres (the test database): both directions are no-ops and must not throw.
    $migration->up();
    $migration->down();

    expect(Schema::hasTable('sale_items'))->toBeTrue();
});
