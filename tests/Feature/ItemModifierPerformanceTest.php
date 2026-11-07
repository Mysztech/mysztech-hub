<?php

use App\Filament\Customer\Resources\Modifiers\Pages\CreateModifier;
use App\Filament\Customer\Resources\Modifiers\Pages\EditModifier;
use App\Models\ItemModifier;
use App\Models\Modifier;
use App\Services\DataChangeEventService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $tables = ['items', 'modifiers', 'item_modifier', 'outlets', 'item_outlet'];
    $this->createdItemModifierTables = false;

    if (collect($tables)->contains(fn (string $table) => Schema::hasTable($table))) {
        $this->markTestSkipped('Real item tables exist; this test only runs against throwaway tables.');
    }

    $this->createdItemModifierTables = true;

    Schema::create('items', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name');
        $table->string('category_id')->nullable();
        $table->timestamps();
    });

    Schema::create('modifiers', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name');
        $table->timestamps();
    });

    Schema::create('item_modifier', function (Blueprint $table) {
        $table->string('item_id');
        $table->string('modifier_id');
        $table->integer('required_num')->nullable();
        $table->timestamps();
        $table->unique(['item_id', 'modifier_id']);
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

    DB::table('items')->insert([
        ['id' => 'item-a', 'name' => 'A', 'category_id' => 'selected'],
        ['id' => 'item-b', 'name' => 'B', 'category_id' => 'selected'],
        ['id' => 'item-c', 'name' => 'C', 'category_id' => 'other'],
    ]);
    DB::table('modifiers')->insert(['id' => 'modifier-a', 'name' => 'Extras']);
    DB::table('outlets')->insert([
        ['id' => 'outlet-a', 'name' => 'A'],
        ['id' => 'outlet-b', 'name' => 'B'],
    ]);
    DB::table('item_outlet')->insert([
        ['item_id' => 'item-a', 'outlet_id' => 'outlet-a'],
        ['item_id' => 'item-c', 'outlet_id' => 'outlet-b'],
    ]);
});

afterEach(function () {
    if (! $this->createdItemModifierTables) {
        return;
    }

    foreach (['item_outlet', 'outlets', 'item_modifier', 'modifiers', 'items'] as $table) {
        Schema::dropIfExists($table);
    }
});

it('syncs category items with one pivot lookup', function (string $pageClass) {
    DB::table('item_modifier')->insert([
        'item_id' => 'item-c',
        'modifier_id' => 'modifier-a',
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $page = new $pageClass;
    $page->record = Modifier::withoutGlobalScopes()->findOrFail('modifier-a');

    DataChangeEventService::withoutSync(function () use ($page) {
        $method = new ReflectionMethod($page, 'applyModifierToCategoryItems');
        $method->invoke($page, ['selected']);
    });

    $pivotLookupCount = collect(DB::getQueryLog())->filter(
        fn (array $query) => str_starts_with(strtolower($query['query']), 'select')
            && str_contains(strtolower($query['query']), 'item_modifier')
    )->count();
    DB::disableQueryLog();

    expect(DB::table('item_modifier')->orderBy('item_id')->pluck('item_id')->all())
        ->toBe(['item-a', 'item-b', 'item-c'])
        ->and($pivotLookupCount)->toBe(1);
})->with([
    'create page' => [CreateModifier::class],
    'edit page' => [EditModifier::class],
]);

it('resolves only the outlets linked to the item modifier', function () {
    $itemModifier = new ItemModifier([
        'item_id' => 'item-a',
        'modifier_id' => 'modifier-a',
    ]);

    expect($itemModifier->outlets()->pluck('outlets.id')->all())->toBe(['outlet-a']);
});
