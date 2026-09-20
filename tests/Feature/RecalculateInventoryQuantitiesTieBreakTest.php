<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

// Same approach as the other cleanup command tests: the real migrations are PostgreSQL-flavoured, so
// only the tables the command reads are built, in a throwaway in-memory SQLite database. Model events
// are switched off so the InventoryTransaction/InventoryOutlet observers don't rewrite rows underneath.

beforeEach(function () {
    $this->originalConnection = config('database.default');

    config([
        'database.connections.recalc_tie_break' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ],
        'database.default' => 'recalc_tie_break',
    ]);
    DB::purge('recalc_tie_break');
    Storage::fake();

    Schema::create('outlets', function ($t) {
        $t->string('id')->primary();
        $t->string('company_id')->nullable();
        $t->string('name')->nullable();
    });
    Schema::create('inventories', function ($t) {
        $t->string('id')->primary();
        $t->string('company_id')->nullable();
        $t->string('name')->nullable();
        $t->decimal('current_quantity', 16, 4)->default(0);
        $t->timestamps();
    });
    Schema::create('inventory_outlet', function ($t) {
        $t->string('inventory_id');
        $t->string('outlet_id');
        $t->decimal('current_quantity', 16, 4)->default(0);
        $t->decimal('low_stock_threshold', 16, 4)->default(0);
        $t->timestamp('low_stock_notified_at')->nullable();
        $t->boolean('is_enabled')->default(true);
        $t->timestamps();
    });
    Schema::create('inventory_transactions', function ($t) {
        $t->string('id')->primary();
        $t->string('inventory_id')->nullable();
        $t->string('company_id')->nullable();
        $t->string('outlet_id')->nullable();
        $t->string('type')->nullable();
        $t->string('reason')->nullable();
        $t->decimal('quantity', 16, 4)->default(0);
        $t->decimal('counted_quantity', 16, 4)->nullable();
        $t->decimal('difference_quantity', 16, 4)->nullable();
        $t->decimal('unit_cost', 16, 4)->default(0);
        $t->decimal('total_cost', 16, 4)->default(0);
        $t->decimal('stock_after', 16, 4)->default(0);
        $t->string('name')->nullable();
        $t->timestamp('performed_at')->nullable();
        $t->timestamps();
    });

    DB::table('outlets')->insert(['id' => 'outlet-1', 'company_id' => 'company-1', 'name' => 'Main']);
    DB::table('inventories')->insert([
        'id' => 'inv-1', 'company_id' => 'company-1', 'name' => 'Mutton Curry Stocks', 'current_quantity' => 44,
    ]);
    DB::table('inventory_outlet')->insert([
        'inventory_id' => 'inv-1', 'outlet_id' => 'outlet-1', 'current_quantity' => 44,
    ]);

    Model::unsetEventDispatcher();
});

afterEach(function () {
    Model::setEventDispatcher(app('events'));
    config(['database.default' => $this->originalConnection]);
    DB::purge('recalc_tie_break');
});

function insertStockTransaction(string $id, string $type, float $counted, float $before, float $after, string $at): void
{
    DB::table('inventory_transactions')->insert([
        'id' => $id,
        'inventory_id' => 'inv-1',
        'company_id' => 'company-1',
        'outlet_id' => 'outlet-1',
        'type' => $type, // '1' = Stock In, '2' = Stock Out
        'counted_quantity' => $counted,
        'difference_quantity' => $type === '2' ? -$counted : $counted,
        'quantity' => $before,
        'stock_after' => $after,
        'performed_at' => $at,
        'created_at' => $at,
        'updated_at' => $at,
    ]);
}

function stockRow(string $id): object
{
    return DB::table('inventory_transactions')->where('id', $id)->first();
}

test('transactions stamped in the same second are recalculated in id order', function () {
    insertStockTransaction('t0', '1', 45, 0, 45, '2026-09-20 15:45:40');

    // A Stock Out (older ULID, so made first on the device) and a Stock In made in the same second.
    // The server applied the In first, so the stored before/after values follow that order and
    // the Out shows "before 46". The In is inserted first, so its row comes first without an id tie-break.
    insertStockTransaction('t1b-in', '1', 1, 45, 46, '2026-09-20 16:47:46');
    insertStockTransaction('t1a-out', '2', 1, 46, 45, '2026-09-20 16:47:46');
    // 't1a-out' < 't1b-in' by id, so the Out is the earlier row.

    insertStockTransaction('t2', '2', 1, 45, 44, '2026-09-20 16:50:58');

    $this->artisan('inventory:recalculate-quantities', ['--fix-transactions' => true])->assertSuccessful();

    // By id the Out comes first: 45 -> 44, then the In: 44 -> 45. The chain is now unbroken.
    expect((float) stockRow('t1a-out')->quantity)->toBe(45.0)
        ->and((float) stockRow('t1a-out')->stock_after)->toBe(44.0)
        ->and((float) stockRow('t1b-in')->quantity)->toBe(44.0)
        ->and((float) stockRow('t1b-in')->stock_after)->toBe(45.0)
        ->and((float) stockRow('t2')->quantity)->toBe(45.0)
        ->and((float) stockRow('t2')->stock_after)->toBe(44.0);
});

test('the outlet stock still ends on the last transaction after the reorder', function () {
    insertStockTransaction('t0', '1', 45, 0, 45, '2026-09-20 15:45:40');
    insertStockTransaction('t1b-in', '1', 1, 45, 46, '2026-09-20 16:47:46');
    insertStockTransaction('t1a-out', '2', 1, 46, 45, '2026-09-20 16:47:46');
    insertStockTransaction('t2', '2', 1, 45, 44, '2026-09-20 16:50:58');

    $this->artisan('inventory:recalculate-quantities', ['--fix-transactions' => true])->assertSuccessful();

    expect((float) DB::table('inventory_outlet')->where('inventory_id', 'inv-1')->value('current_quantity'))->toBe(44.0);
});

test('--dry-run leaves the stored values alone', function () {
    insertStockTransaction('t0', '1', 45, 0, 45, '2026-09-20 15:45:40');
    insertStockTransaction('t1b-in', '1', 1, 45, 46, '2026-09-20 16:47:46');
    insertStockTransaction('t1a-out', '2', 1, 46, 45, '2026-09-20 16:47:46');

    $this->artisan('inventory:recalculate-quantities', ['--fix-transactions' => true, '--dry-run' => true])->assertSuccessful();

    expect((float) stockRow('t1a-out')->quantity)->toBe(46.0)
        ->and((float) stockRow('t1b-in')->quantity)->toBe(45.0);
});
