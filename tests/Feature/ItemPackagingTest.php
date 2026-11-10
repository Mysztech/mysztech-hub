<?php

use App\Enums\ItemSoldByEnum;
use App\Http\Resources\v1\ItemPackagingUnitResource;
use App\Models\Item;
use App\Models\ItemPackagingUnit;
use App\Observers\ItemObserver;
use App\Services\ItemPackagingService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $tables = ['deleted_pivots', 'item_packaging_unit', 'item_outlet', 'outlets', 'items'];
    $this->createdItemPackagingTables = false;

    if (collect($tables)->contains(fn (string $table): bool => Schema::hasTable($table))) {
        $this->markTestSkipped('Real item tables exist; this test only runs against throwaway tables.');
    }

    $this->createdItemPackagingTables = true;

    Schema::create('items', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name');
        $table->string('sold_by')->default(ItemSoldByEnum::Item()->value);
        $table->boolean('variants_enabled')->default(false);
        $table->boolean('packaging_enabled')->default(false);
        $table->decimal('price', 12, 2)->nullable();
        $table->timestamps();
    });

    Schema::create('outlets', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name');
        $table->timestamps();
    });

    Schema::create('item_outlet', function (Blueprint $table) {
        $table->string('item_id');
        $table->string('outlet_id');
        $table->timestamps();
        $table->unique(['item_id', 'outlet_id']);
    });

    Schema::create('item_packaging_unit', function (Blueprint $table) {
        $table->string('item_id');
        $table->string('unit_item_id');
        $table->decimal('quantity', 12, 3);
        $table->timestamps();
        $table->unique(['item_id', 'unit_item_id']);
    });

    Schema::create('deleted_pivots', function (Blueprint $table) {
        $table->id();
        $table->string('pivot_table');
        $table->string('parent_model');
        $table->string('parent_key');
        $table->string('related_model');
        $table->string('related_key');
        $table->json('pivot_values')->nullable();
        $table->timestamps();
    });

    Model::unsetEventDispatcher();
});

afterEach(function () {
    Model::setEventDispatcher(app('events'));

    if (! $this->createdItemPackagingTables) {
        return;
    }

    foreach (['deleted_pivots', 'item_packaging_unit', 'item_outlet', 'outlets', 'items'] as $table) {
        Schema::dropIfExists($table);
    }
});

function packagingTestItem(string $id, string $name, array $attributes = []): Item
{
    return Item::forceCreate(array_merge([
        'id' => $id,
        'name' => $name,
        'sold_by' => ItemSoldByEnum::Item()->value,
        'price' => 10,
    ], $attributes));
}

function packagingTestOutlet(Item ...$items): void
{
    DB::table('outlets')->insert([
        'id' => 'outlet-a',
        'name' => 'Main',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    foreach ($items as $item) {
        $item->outlets()->attach('outlet-a');
    }
}

it('stores registered units without deriving the packaging price', function () {
    $packaging = packagingTestItem('package-a', 'Breakfast Set', ['price' => 18]);
    $coffee = packagingTestItem('unit-coffee', 'Coffee', ['price' => 7]);
    packagingTestOutlet($packaging, $coffee);

    app(ItemPackagingService::class)->sync($packaging, true, [
        ['unit_item_id' => $coffee->id, 'quantity' => 2],
    ]);

    $coffee->update(['price' => 9]);
    $storedUnit = ItemPackagingUnit::query()->firstOrFail();

    expect($packaging->fresh()->packaging_enabled)->toBeTrue()
        ->and((float) $packaging->fresh()->price)->toBe(18.0)
        ->and((float) $storedUnit->fresh()->quantity)->toBe(2.0)
        ->and((float) $packaging->packagingUnits()->first()->pivot->quantity)->toBe(2.0);
});

it('retains the unit setup when packaging is disabled', function () {
    $packaging = packagingTestItem('package-a', 'Breakfast Set');
    $coffee = packagingTestItem('unit-coffee', 'Coffee');
    packagingTestOutlet($packaging, $coffee);

    $service = app(ItemPackagingService::class);
    $service->sync($packaging, true, [['unit_item_id' => $coffee->id, 'quantity' => 1]]);
    $service->sync($packaging->fresh(), false, []);

    expect($packaging->fresh()->packaging_enabled)->toBeFalse()
        ->and($packaging->packagingUnits()->count())->toBe(1);
});

it('rejects self references, nested packaging and fractional counted units', function () {
    $packaging = packagingTestItem('package-a', 'Breakfast Set');
    $nested = packagingTestItem('package-b', 'Nested Set', ['packaging_enabled' => true]);
    $coffee = packagingTestItem('unit-coffee', 'Coffee');
    packagingTestOutlet($packaging, $nested, $coffee);
    $service = app(ItemPackagingService::class);

    expect(fn () => $service->sync($packaging, true, [['unit_item_id' => $packaging->id, 'quantity' => 1]]))
        ->toThrow(ValidationException::class, 'cannot contain itself')
        ->and(fn () => $service->sync($packaging, true, [['unit_item_id' => $nested->id, 'quantity' => 1]]))
        ->toThrow(ValidationException::class, 'cannot be nested')
        ->and(fn () => $service->sync($packaging, true, [['unit_item_id' => $coffee->id, 'quantity' => 1.5]]))
        ->toThrow(ValidationException::class, 'whole number');
});

it('rejects units unavailable at a packaging outlet', function () {
    $packaging = packagingTestItem('package-a', 'Breakfast Set');
    $coffee = packagingTestItem('unit-coffee', 'Coffee');
    packagingTestOutlet($packaging);

    expect(fn () => app(ItemPackagingService::class)->sync($packaging, true, [
        ['unit_item_id' => $coffee->id, 'quantity' => 1],
    ]))->toThrow(ValidationException::class, 'available in every outlet');
});

it('rejects variants on an item used by active packaging', function () {
    $packaging = packagingTestItem('package-a', 'Breakfast Set');
    $coffee = packagingTestItem('unit-coffee', 'Coffee');
    packagingTestOutlet($packaging, $coffee);

    $service = app(ItemPackagingService::class);
    $service->sync($packaging, true, [['unit_item_id' => $coffee->id, 'quantity' => 1]]);
    $coffee->variants_enabled = true;

    expect(fn () => $service->sync($coffee, false, []))
        ->toThrow(ValidationException::class, 'cannot use variants');
});

it('prevents deleting an item used by active packaging', function () {
    $packaging = packagingTestItem('package-a', 'Breakfast Set');
    $coffee = packagingTestItem('unit-coffee', 'Coffee');
    packagingTestOutlet($packaging, $coffee);
    app(ItemPackagingService::class)->sync($packaging, true, [['unit_item_id' => $coffee->id, 'quantity' => 1]]);

    expect(fn () => (new ItemObserver)->deleting($coffee))
        ->toThrow(ValidationException::class, 'used in Unit & Packaging');
});

it('serializes packaging units and tracks them as outbound-only sync data', function () {
    $unit = new ItemPackagingUnit([
        'item_id' => 'package-a',
        'unit_item_id' => 'unit-coffee',
        'quantity' => 2.5,
    ]);
    $payload = (new ItemPackagingUnitResource($unit))->toArray(new Request);

    expect($payload)
        ->toMatchArray([
            'item_id' => 'package-a',
            'unit_item_id' => 'unit-coffee',
            'quantity' => '2.500',
        ])
        ->and(config('data-sync.tracked_models'))->toContain(ItemPackagingUnit::class)
        ->and(config('data-sync.syncable_models'))->not->toContain(ItemPackagingUnit::class);
});
