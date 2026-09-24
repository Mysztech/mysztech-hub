<?php

use App\Models\DeletedPivot;
use App\Models\Item;
use App\Services\DataChangeEventService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Saving the "edit item" form syncs Item::outlets(), which goes through
 * BelongsToManyWithDeletedPivots::sync() -> KeepsDeletedPivots. That code used
 * to feed array_diff()'s preserved numeric offsets back into the lookup of the
 * pivot rows about to be removed, so the query became
 * `... where "item_id" = '01k...' and "outlet_id" in (14)` and PostgreSQL
 * aborted the save with
 * "operator does not exist: character = integer".
 *
 * Runs on throwaway tables, and skips when the real ones exist so it cannot
 * write rows into a migrated database.
 */
beforeEach(function () {
    $tables = ['items', 'outlets', 'item_outlet', 'deleted_pivots'];

    if (collect($tables)->contains(fn (string $table) => Schema::hasTable($table))) {
        $this->markTestSkipped('Real item tables exist; this test only runs against throwaway tables.');
    }

    Schema::create('items', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name')->nullable();
        $table->timestamps();
    });

    // Only instantiated for its morph class; no rows are needed.
    Schema::create('outlets', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name')->nullable();
        $table->timestamps();
    });

    // char(26) on the real schema: it will not compare against an integer.
    Schema::create('item_outlet', function (Blueprint $table) {
        $table->char('item_id', 26);
        $table->char('outlet_id', 26);
        $table->timestamps();
    });

    Schema::create('deleted_pivots', function (Blueprint $table) {
        $table->id();
        $table->string('pivot_table', 100);
        $table->string('parent_model', 100);
        $table->string('parent_key', 40);
        $table->string('related_model', 100);
        $table->string('related_key', 40);
        $table->json('pivot_values')->nullable();
        $table->timestamps();
    });

    // Item is a tracked model; keep the broadcast pipeline out of the way.
    $spy = Mockery::mock(DataChangeEventService::class)->shouldIgnoreMissing();
    $spy->shouldReceive('dispatchDataChangeEvent')->andReturnNull();
    app()->instance(DataChangeEventService::class, $spy);
});

afterEach(function () {
    foreach (['deleted_pivots', 'item_outlet', 'outlets', 'items'] as $table) {
        Schema::dropIfExists($table);
    }
});

function itemOutletUlid(string $suffix): string
{
    return str_pad($suffix, 26, '0', STR_PAD_LEFT);
}

it('syncs item outlets when only the first outlet is kept', function () {
    $item = Item::forceCreate(['id' => itemOutletUlid('item1'), 'name' => 'Nasi Lemak']);

    $keep = itemOutletUlid('outleta');
    $item->outlets()->sync([$keep, itemOutletUlid('outletb'), itemOutletUlid('outletc')]);

    // Detaching everything but the *first* outlet is what used to break: the
    // removed ids keep offsets 1 and 2, which were then bound as integers.
    $item->outlets()->sync([$keep]);

    expect($item->outlets()->allRelatedIds()->sort()->values()->all())->toBe([$keep]);
});

it('records the detached outlets as deleted pivots instead of their offsets', function () {
    $item = Item::forceCreate(['id' => itemOutletUlid('item2'), 'name' => 'Teh Ais']);

    $keep = itemOutletUlid('outleta');
    $removed = [itemOutletUlid('outletb'), itemOutletUlid('outletc')];

    $item->outlets()->sync([$keep, ...$removed]);
    $item->outlets()->sync([$keep]);

    expect(
        DeletedPivot::query()
            ->where('pivot_table', 'item_outlet')
            ->where('parent_key', $item->getKey())
            ->pluck('related_key')
            ->sort()
            ->values()
            ->all()
    )->toBe($removed);
});

it('keeps the pivot rows of the outlets that are detached one by one', function () {
    $item = Item::forceCreate(['id' => itemOutletUlid('item3'), 'name' => 'Roti Canai']);

    $outlets = [itemOutletUlid('outleta'), itemOutletUlid('outletb'), itemOutletUlid('outletc')];
    $item->outlets()->sync($outlets);

    $item->outlets()->detach($outlets[2]);

    expect($item->outlets()->allRelatedIds()->sort()->values()->all())
        ->toBe([$outlets[0], $outlets[1]])
        ->and(
            DeletedPivot::query()
                ->where('pivot_table', 'item_outlet')
                ->where('parent_key', $item->getKey())
                ->pluck('related_key')
                ->sort()
                ->values()
                ->all()
        )->toBe([$outlets[2]]);
});
