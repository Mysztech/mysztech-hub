<?php

use App\Enums\ItemSoldByEnum;
use App\Filament\Customer\Resources\ComboSets\ComboSetResource;
use App\Http\Resources\v1\ItemPackagingSetItemResource;
use App\Http\Resources\v1\ItemPackagingSetResource;
use App\Models\Item;
use App\Models\ItemPackagingSet;
use App\Models\ItemPackagingSetItem;
use App\Observers\ItemObserver;
use App\Services\ItemPackagingService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->itemPackagingDatabaseDefault = config('database.default');
    $this->itemPackagingSqliteConnection = config('database.connections.sqlite');
    config([
        'database.default' => 'sqlite',
        'database.connections.sqlite' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
    ]);
    DB::purge('sqlite');

    $tables = ['item_packaging_set_items', 'item_packaging_sets', 'item_outlet', 'outlets', 'items'];
    $this->createdItemPackagingTables = false;

    if (collect($tables)->contains(fn (string $table): bool => Schema::hasTable($table))) {
        $this->markTestSkipped('Real item tables exist; this test only runs against throwaway tables.');
    }

    $this->createdItemPackagingTables = true;

    Schema::create('items', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name');
        $table->string('category_id')->nullable();
        $table->string('sold_by')->default(ItemSoldByEnum::Item()->value);
        $table->boolean('variants_enabled')->default(false);
        $table->boolean('packaging_enabled')->default(false);
        $table->decimal('price', 12, 2)->nullable();
        $table->timestamps();
    });

    Schema::create('outlets', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name');
        $table->string('company_id')->nullable();
        $table->timestamps();
    });

    Schema::create('item_outlet', function (Blueprint $table) {
        $table->string('item_id');
        $table->string('outlet_id');
        $table->timestamps();
        $table->unique(['item_id', 'outlet_id']);
    });

    Schema::create('item_packaging_sets', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('item_id');
        $table->string('name');
        $table->unsignedInteger('selection_count');
        $table->unsignedInteger('order_column')->default(0);
        $table->timestamps();
    });

    Schema::create('item_packaging_set_items', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('item_packaging_set_id');
        $table->string('unit_item_id');
        $table->timestamps();
        $table->unique(['item_packaging_set_id', 'unit_item_id'], 'ipsi_set_unit_unique');
    });

    Model::unsetEventDispatcher();
});

afterEach(function () {
    Model::setEventDispatcher(app('events'));

    if (! $this->createdItemPackagingTables) {
        return;
    }

    foreach (['item_packaging_set_items', 'item_packaging_sets', 'item_outlet', 'outlets', 'items'] as $table) {
        Schema::dropIfExists($table);
    }

    DB::purge('sqlite');
    config([
        'database.default' => $this->itemPackagingDatabaseDefault,
        'database.connections.sqlite' => $this->itemPackagingSqliteConnection,
    ]);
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

function westernComboSets(Item $pasta, Item $macCheese, Item $drink): array
{
    return [
        [
            'name' => 'Pasta',
            'selection_count' => 2,
            'choices' => [
                ['unit_item_id' => $pasta->id],
                ['unit_item_id' => $macCheese->id],
            ],
        ],
        [
            'name' => 'Drinks',
            'selection_count' => 1,
            'choices' => [
                ['unit_item_id' => $drink->id],
            ],
        ],
    ];
}

it('offers items registered at every selected combo outlet and retains prior selections', function () {
    Schema::create('categories', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name');
    });
    DB::table('categories')->insert([
        ['id' => 'shared', 'name' => 'Shared'],
        ['id' => 'first', 'name' => 'First'],
        ['id' => 'second', 'name' => 'Second'],
    ]);
    $both = packagingTestItem('both', 'Both outlets', ['category_id' => 'shared']);
    $first = packagingTestItem('first', 'First outlet', ['category_id' => 'first']);
    $second = packagingTestItem('second', 'Second outlet', ['category_id' => 'second']);
    packagingTestOutlet($both, $first);
    DB::table('outlets')->where('id', 'outlet-a')->update(['company_id' => 'company-a']);
    DB::table('outlets')->insert(['id' => 'outlet-b', 'name' => 'Second', 'company_id' => 'company-a']);
    $both->outlets()->attach('outlet-b');
    $second->outlets()->attach('outlet-b');
    Auth::shouldReceive('user')->andReturn((object) ['staff' => (object) ['company_id' => 'company-a']]);

    expect(ComboSetResource::availableItems())->toBe([])
        ->and(ComboSetResource::availableItems(null, [], ['outlet-a']))->toBe(['both' => 'Both outlets', 'first' => 'First outlet'])
        ->and(ComboSetResource::availableItems(null, [], ['outlet-a', 'outlet-b']))->toBe(['both' => 'Both outlets'])
        ->and(ComboSetResource::availableItems(null, ['first'], ['outlet-b']))->toBe([
            'first' => 'First outlet', 'both' => 'Both outlets', 'second' => 'Second outlet',
        ])
        ->and(ComboSetResource::availableCategories([]))->toBe([])
        ->and(ComboSetResource::availableCategories(['outlet-a']))->toBe(['first' => 'First', 'shared' => 'Shared'])
        ->and(ComboSetResource::availableCategories(['outlet-a', 'outlet-b']))->toBe(['shared' => 'Shared'])
        ->and(ComboSetResource::availableCategories(['outlet-b']))->toBe(['second' => 'Second', 'shared' => 'Shared']);
});

it('stores named combo sets with selectable registered items and an independent price', function () {
    $combo = packagingTestItem('combo-western', 'Western Combo', ['price' => 28]);
    $bolognese = packagingTestItem('pasta-bolognese', 'Bolognese', ['price' => 15]);
    $macCheese = packagingTestItem('pasta-mac-cheese', 'Mac Cheese', ['price' => 14]);
    $orangeJuice = packagingTestItem('drink-orange', 'Orange Juice', ['price' => 6]);
    packagingTestOutlet($combo, $bolognese, $macCheese, $orangeJuice);

    app(ItemPackagingService::class)->sync($combo, true, westernComboSets($bolognese, $macCheese, $orangeJuice));
    $bolognese->update(['price' => 18]);

    expect($combo->fresh()->packaging_enabled)->toBeTrue()
        ->and((float) $combo->fresh()->price)->toBe(28.0)
        ->and($combo->packagingSets()->count())->toBe(2)
        ->and($combo->packagingSets()->first()->name)->toBe('Pasta')
        ->and($combo->packagingSets()->first()->selection_count)->toBe(2)
        ->and($combo->packagingSets()->first()->choices()->count())->toBe(2);
});

it('retains saved combo sets when the combo switch is disabled', function () {
    $combo = packagingTestItem('combo-western', 'Western Combo');
    $bolognese = packagingTestItem('pasta-bolognese', 'Bolognese');
    $macCheese = packagingTestItem('pasta-mac-cheese', 'Mac Cheese');
    $orangeJuice = packagingTestItem('drink-orange', 'Orange Juice');
    packagingTestOutlet($combo, $bolognese, $macCheese, $orangeJuice);

    $service = app(ItemPackagingService::class);
    $service->sync($combo, true, westernComboSets($bolognese, $macCheese, $orangeJuice));
    $service->sync($combo->fresh(), false, []);

    expect($combo->fresh()->packaging_enabled)->toBeFalse()
        ->and($combo->packagingSets()->count())->toBe(2);
});

it('allows customers to choose the same registered item more than once', function () {
    $combo = packagingTestItem('combo-western', 'Western Combo');
    $pasta = packagingTestItem('pasta-bolognese', 'Bolognese');
    packagingTestOutlet($combo, $pasta);

    app(ItemPackagingService::class)->sync($combo, true, [[
        'name' => 'Pasta',
        'selection_count' => 3,
        'choices' => [['unit_item_id' => $pasta->id]],
    ]]);

    $set = $combo->fresh()->packagingSets()->first();

    expect($set->selection_count)->toBe(3)
        ->and($set->choices()->pluck('unit_item_id')->all())->toBe([$pasta->id]);
});

it('allows a variant item as a registered combo choice', function () {
    $combo = packagingTestItem('combo-western', 'Western Combo');
    $pasta = packagingTestItem('pasta-bolognese', 'Bolognese', ['variants_enabled' => true]);
    packagingTestOutlet($combo, $pasta);

    app(ItemPackagingService::class)->sync($combo, true, [[
        'name' => 'Pasta',
        'selection_count' => 1,
        'choices' => [['unit_item_id' => $pasta->id]],
    ]]);

    expect($combo->fresh()->packagingSets()->first()->choices()->pluck('unit_item_id')->all())
        ->toBe([$pasta->id]);
});

it('rejects a choice unavailable at a combo outlet', function () {
    $combo = packagingTestItem('combo-western', 'Western Combo');
    $pasta = packagingTestItem('pasta-bolognese', 'Bolognese');
    packagingTestOutlet($combo);

    expect(fn () => app(ItemPackagingService::class)->sync($combo, true, [[
        'name' => 'Pasta',
        'selection_count' => 1,
        'choices' => [['unit_item_id' => $pasta->id]],
    ]]))->toThrow(ValidationException::class, 'available in every outlet');
});

it('revalidates saved combo configuration after an item edit', function () {
    $combo = packagingTestItem('combo-western', 'Western Combo');
    $pasta = packagingTestItem('pasta-bolognese', 'Bolognese');
    packagingTestOutlet($combo, $pasta);

    $service = app(ItemPackagingService::class);
    $service->sync($combo, true, [[
        'name' => 'Pasta',
        'selection_count' => 1,
        'choices' => [['unit_item_id' => $pasta->id]],
    ]]);
    $combo->update(['variants_enabled' => true]);

    expect(fn () => $service->validateStored($combo->fresh()))
        ->toThrow(ValidationException::class, 'Combo items cannot use variants.');
});

it('prevents deleting an item offered in an active combo', function () {
    $combo = packagingTestItem('combo-western', 'Western Combo');
    $pasta = packagingTestItem('pasta-bolognese', 'Bolognese');
    packagingTestOutlet($combo, $pasta);
    app(ItemPackagingService::class)->sync($combo, true, [[
        'name' => 'Pasta',
        'selection_count' => 1,
        'choices' => [['unit_item_id' => $pasta->id]],
    ]]);

    expect(fn () => (new ItemObserver)->deleting($pasta))
        ->toThrow(ValidationException::class, 'offered in an active combo');
});

it('serializes combo sets and choices as outbound-only sync data', function () {
    $set = new ItemPackagingSet([
        'item_id' => 'combo-western',
        'name' => 'Pasta',
        'selection_count' => 2,
        'order_column' => 0,
    ]);
    $set->id = 'set-pasta';
    $choice = new ItemPackagingSetItem([
        'item_packaging_set_id' => 'set-pasta',
        'unit_item_id' => 'pasta-bolognese',
    ]);
    $choice->id = 'choice-pasta';

    expect((new ItemPackagingSetResource($set))->toArray(new Request))
        ->toMatchArray(['name' => 'Pasta', 'selection_count' => 2])
        ->and((new ItemPackagingSetItemResource($choice))->toArray(new Request))
        ->toMatchArray(['item_packaging_set_id' => 'set-pasta', 'unit_item_id' => 'pasta-bolognese'])
        ->and(config('data-sync.tracked_models'))->toContain(ItemPackagingSet::class, ItemPackagingSetItem::class)
        ->and(config('data-sync.syncable_models'))->not->toContain(ItemPackagingSet::class, ItemPackagingSetItem::class);
});
