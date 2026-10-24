<?php

use App\Models\Item;
use App\Models\ItemOutletPrice;
use App\Services\ItemOutletPriceService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $tables = ['item_outlet_prices', 'item_outlet', 'outlets', 'items'];

    if (collect($tables)->contains(fn (string $table) => Schema::hasTable($table))) {
        $this->markTestSkipped('Real item/outlet tables exist; this test only runs against throwaway tables.');
    }

    Schema::create('items', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name')->nullable();
        $table->decimal('price', 16, 4)->nullable();
        $table->boolean('outlet_pricing_enabled')->default(false);
        $table->boolean('variants_enabled')->default(false);
        $table->json('variant_option_json')->nullable();
        $table->timestamps();
    });

    Schema::create('outlets', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name')->nullable();
        $table->timestamps();
    });

    Schema::create('item_outlet', function (Blueprint $table) {
        $table->string('item_id');
        $table->string('outlet_id');
        $table->timestamps();
    });

    Schema::create('item_outlet_prices', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('item_id');
        $table->string('outlet_id');
        $table->string('variant_key')->default('');
        $table->decimal('selling_price', 16, 4);
        $table->timestamps();
        $table->softDeletes();
        $table->unique(['item_id', 'outlet_id', 'variant_key']);
    });
});

afterEach(function () {
    foreach (['item_outlet_prices', 'item_outlet', 'outlets', 'items'] as $table) {
        Schema::dropIfExists($table);
    }
});

it('uses an outlet override without changing the global item price', function () {
    $item = Item::forceCreate(['id' => 'item-1', 'name' => 'Coffee', 'price' => 10]);
    ItemOutletPrice::forceCreate([
        'id' => 'price-1',
        'item_id' => $item->id,
        'outlet_id' => 'outlet-a',
        'variant_key' => '',
        'selling_price' => 12,
    ]);

    $service = app(ItemOutletPriceService::class);

    expect((float) $service->resolve($item, 'outlet-a'))->toBe(12.0)
        ->and((float) $service->resolve($item, 'outlet-b'))->toBe(10.0)
        ->and((float) $item->fresh()->price)->toBe(10.0);
});

it('preserves a null global price for an open-price item', function () {
    $item = Item::forceCreate(['id' => 'item-open', 'name' => 'Open item', 'price' => null]);

    expect(app(ItemOutletPriceService::class)->resolve($item, 'outlet-a'))->toBeNull();
});

it('does not fall back to the base price while strict outlet pricing is enabled', function () {
    $item = Item::forceCreate([
        'id' => 'item-strict',
        'name' => 'Strict item',
        'price' => 10,
        'outlet_pricing_enabled' => true,
    ]);

    expect(app(ItemOutletPriceService::class)->resolve($item, 'outlet-a'))->toBeNull();
});

it('allows open prices when strict outlet pricing is enabled', function () {
    $service = app(ItemOutletPriceService::class);

    expect(fn () => $service->validateStrict(true, ['outlet-a', 'outlet-b'], [''], [
        ['outlet_id' => 'outlet-a', 'variant_key' => '', 'selling_price' => null],
        ['outlet_id' => 'outlet-b', 'variant_key' => '', 'selling_price' => null],
    ]))->not->toThrow(ValidationException::class);
});

it('supports independent variant prices and a zero-price override', function () {
    $item = Item::forceCreate([
        'id' => 'item-variant',
        'name' => 'Coffee',
        'variants_enabled' => true,
        'variant_option_json' => [
            ['id' => 'small', 'name' => 'Small', 'price' => 5],
            ['id' => 'large', 'name' => 'Large', 'price' => 7],
        ],
    ]);
    ItemOutletPrice::forceCreate([
        'id' => 'price-free-small',
        'item_id' => $item->id,
        'outlet_id' => 'outlet-a',
        'variant_key' => 'small',
        'selling_price' => 0,
    ]);

    $service = app(ItemOutletPriceService::class);

    expect((float) $service->resolve($item, 'outlet-a', 'small'))->toBe(0.0)
        ->and((float) $service->resolve($item, 'outlet-a', 'large'))->toBe(7.0)
        ->and((float) $service->resolve($item, 'outlet-b', 'small'))->toBe(5.0);
});

it('removes overrides for outlets no longer assigned to the item', function () {
    $item = Item::forceCreate([
        'id' => 'item-sync',
        'name' => 'Tea',
        'price' => 4,
        'outlet_pricing_enabled' => true,
    ]);
    DB::table('outlets')->insert(['id' => 'outlet-a', 'name' => 'Outlet A', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('item_outlet')->insert(['item_id' => $item->id, 'outlet_id' => 'outlet-a', 'created_at' => now(), 'updated_at' => now()]);

    ItemOutletPrice::forceCreate(['id' => 'price-current', 'item_id' => $item->id, 'outlet_id' => 'outlet-a', 'variant_key' => '', 'selling_price' => 5]);
    ItemOutletPrice::forceCreate(['id' => 'price-stale', 'item_id' => $item->id, 'outlet_id' => 'outlet-old', 'variant_key' => '', 'selling_price' => 6]);

    app(ItemOutletPriceService::class)->sync($item, [
        ['outlet_id' => 'outlet-a', 'variant_key' => '', 'selling_price' => 5.5],
    ]);

    expect((float) ItemOutletPrice::find('price-current')->selling_price)->toBe(5.5);
    $this->assertSoftDeleted('item_outlet_prices', ['id' => 'price-stale']);
});
