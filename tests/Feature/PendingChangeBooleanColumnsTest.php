<?php

use App\Models\PredefinedOrder;
use App\Services\PendingChangesService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/*
 * A device frees an open order by syncing is_occupied = 0. On Postgres that used to be turned into
 * the string 'false', and Eloquent's boolean cast compares old and new with (bool), where
 * (bool) 'false' is true -- so a true -> false change looked like "no change" and was left out of
 * the UPDATE. The row kept is_occupied = true while updated_at moved on.
 *
 * The normalizer now hands back real PHP booleans (App\Database\PostgresConnection binds those as
 * 'true'/'false'). SQLite is used here, with the column declared as a literal `boolean` so the
 * normalizer's schema lookup finds it, exactly as it does on Postgres.
 */

beforeEach(function () {
    $this->originalConnection = config('database.default');

    config([
        'database.connections.pending_boolean' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ],
        'database.default' => 'pending_boolean',
    ]);
    DB::purge('pending_boolean');

    DB::statement('CREATE TABLE predefined_orders (
        id varchar primary key,
        outlet_id varchar null,
        name varchar null,
        is_occupied boolean not null default 0,
        remarks varchar null,
        order_column integer null,
        table_id varchar null,
        table_name varchar null,
        is_custom boolean not null default 0,
        created_at datetime null,
        updated_at datetime null
    )');

    Model::unsetEventDispatcher();

    $this->service = new class extends PendingChangesService
    {
        public function normalize(string $modelClass, array $data): array
        {
            return $this->normalizeBooleanColumns($modelClass, $data);
        }
    };
});

afterEach(function () {
    Model::setEventDispatcher(app('events'));
    config(['database.default' => $this->originalConnection]);
    DB::purge('pending_boolean');
});

test('1/0 ints and numeric strings from the device become real booleans', function () {
    $data = $this->service->normalize(PredefinedOrder::class, [
        'name' => '6',
        'is_occupied' => 0,
        'is_custom' => '1',
    ]);

    expect($data['is_occupied'])->toBeFalse()
        ->and($data['is_custom'])->toBeTrue()
        ->and($data['name'])->toBe('6');
});

test('true/false strings become real booleans too', function () {
    $data = $this->service->normalize(PredefinedOrder::class, ['is_occupied' => 'false', 'is_custom' => 'true']);

    expect($data['is_occupied'])->toBeFalse()
        ->and($data['is_custom'])->toBeTrue();
});

test('null and absent boolean columns are left alone', function () {
    $data = $this->service->normalize(PredefinedOrder::class, ['is_occupied' => null, 'name' => 'x']);

    expect($data)->toBe(['is_occupied' => null, 'name' => 'x']);
});

test('a true to false change from the device is seen as dirty by the model', function () {
    $order = new PredefinedOrder;
    $order->setRawAttributes(['id' => 'o1', 'is_occupied' => true], true);

    $order->fill($this->service->normalize(PredefinedOrder::class, ['is_occupied' => 0]));

    expect($order->isDirty('is_occupied'))->toBeTrue()
        ->and($order->getDirty()['is_occupied'])->toBeFalse();
});

test('freeing an occupied open order persists is_occupied = false', function () {
    DB::table('predefined_orders')->insert([
        'id' => 'o1', 'outlet_id' => 'outlet-1', 'name' => '6', 'is_occupied' => 1,
        'created_at' => '2026-09-21 01:00:00', 'updated_at' => '2026-09-21 01:03:19',
    ]);

    $order = PredefinedOrder::find('o1');
    $order->update($this->service->normalize(PredefinedOrder::class, [
        'is_occupied' => 0,
        'updated_at' => '2026-09-21 01:03:26',
    ]));

    $row = DB::table('predefined_orders')->where('id', 'o1')->first();

    expect((bool) $row->is_occupied)->toBeFalse()
        ->and($row->updated_at)->toContain('2026-09-21 01:03:26');
});
