<?php

use App\Models\Item;
use App\Observers\ItemObserver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->originalConnection = config('database.default');

    config([
        'database.connections.combo_options' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
        'database.default' => 'combo_options',
    ]);
    DB::purge('combo_options');

    Schema::create('items', function ($table) {
        $table->char('id', 26)->primary();
        $table->string('name');
    });
    Schema::create('modifier_options', function ($table) {
        $table->char('id', 26)->primary();
        $table->char('modifier_id', 26)->nullable();
        $table->string('name');
        $table->decimal('price')->nullable();
        $table->timestamps();
    });

    $this->migration = require database_path('migrations/2026_11_05_120000_add_item_id_to_modifier_options_table.php');
    $this->migration->up();

    Model::unsetEventDispatcher();
});

afterEach(function () {
    Model::setEventDispatcher(app('events'));
    config(['database.default' => $this->originalConnection]);
    DB::purge('combo_options');
});

it('stores linked catalog items while keeping existing options compatible', function () {
    DB::table('items')->insert([
        'id' => '01KCOMBOITEM00000000000000',
        'name' => 'Fries',
    ]);
    DB::table('modifier_options')->insert([
        [
            'id' => '01KCOMBOOPTION000000000000',
            'item_id' => '01KCOMBOITEM00000000000000',
            'name' => 'Fries',
            'price' => 0,
        ],
        [
            'id' => '01KLEGACYOPTION00000000000',
            'item_id' => null,
            'name' => 'Extra sauce',
            'price' => 1,
        ],
    ]);

    expect(DB::table('modifier_options')->whereNotNull('item_id')->value('item_id'))
        ->toBe('01KCOMBOITEM00000000000000')
        ->and(DB::table('modifier_options')->whereNull('item_id')->value('name'))
        ->toBe('Extra sauce');
});

it('prevents deletion of an item used by a combo option', function () {
    DB::table('items')->insert([
        'id' => '01KCOMBOITEM00000000000000',
        'name' => 'Fries',
    ]);
    DB::table('modifier_options')->insert([
        'id' => '01KCOMBOOPTION000000000000',
        'item_id' => '01KCOMBOITEM00000000000000',
        'name' => 'Fries',
        'price' => 0,
    ]);

    expect(fn () => DB::table('items')->where('id', '01KCOMBOITEM00000000000000')->delete())
        ->toThrow(QueryException::class)
        ->and(DB::table('items')->where('id', '01KCOMBOITEM00000000000000')->exists())
        ->toBeTrue();
});

it('stops model deletion before the item observer removes related data', function () {
    DB::table('items')->insert([
        'id' => '01KCOMBOITEM00000000000000',
        'name' => 'Fries',
    ]);
    DB::table('modifier_options')->insert([
        'id' => '01KCOMBOOPTION000000000000',
        'item_id' => '01KCOMBOITEM00000000000000',
        'name' => 'Fries',
        'price' => 0,
    ]);

    $item = new Item(['id' => '01KCOMBOITEM00000000000000']);

    expect(fn () => (new ItemObserver)->deleting($item))
        ->toThrow(ValidationException::class, 'This item is used in a combo set');
});
