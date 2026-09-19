<?php

use App\Models\DeletedPivot;
use App\Models\Outlet;
use App\Models\PosDevice;
use App\Services\OutletRestoreService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\DeletedModels\Models\DeletedModel;

beforeEach(function () {
    foreach (['shifts', 'item_outlet', 'pos_devices', 'outlets', 'companies', 'deleted_pivots', 'deleted_models'] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('companies', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name')->nullable();
        $table->timestamps();
    });

    Schema::create('outlets', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name');
        $table->string('address')->nullable();
        $table->string('company_id')->nullable();
        $table->timestamps();
    });

    Schema::create('pos_devices', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name')->nullable();
        $table->string('outlet_id')->nullable();
        $table->timestamps();
    });

    // Restoring a POS device broadcasts a data-sync event, which looks up its open shifts.
    Schema::create('shifts', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('pos_device_id')->nullable();
        $table->timestamp('closed_at')->nullable();
        $table->timestamps();
    });

    Schema::create('item_outlet', function (Blueprint $table) {
        $table->string('item_id');
        $table->string('outlet_id');
        $table->timestamps();
    });

    Schema::create('deleted_models', function (Blueprint $table) {
        $table->id();
        $table->string('key', 40);
        $table->string('model');
        $table->json('values');
        $table->timestamps();
        $table->unique(['model', 'key']);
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

    DB::table('companies')->insert(['id' => 'company-1', 'name' => 'Acme', 'created_at' => now(), 'updated_at' => now()]);
});

afterEach(function () {
    foreach (['shifts', 'item_outlet', 'pos_devices', 'outlets', 'companies', 'deleted_pivots', 'deleted_models'] as $table) {
        Schema::dropIfExists($table);
    }
});

function deletedOutlet(string $id = 'outlet-1', string $deletedAt = '2026-09-01 10:00:00'): DeletedModel
{
    return DeletedModel::create([
        'key' => $id,
        'model' => Outlet::class,
        'values' => [
            'id' => $id,
            'name' => 'Main Outlet',
            'address' => '1 High Street',
            'company_id' => 'company-1',
            // Outlet::$appends is snapshotted with the attributes, but is not a column.
            'full_address' => '1 HIGH STREET, CITY, STATE',
            'created_at' => '2025-01-01T00:00:00.000000Z',
            'updated_at' => '2025-01-02T00:00:00.000000Z',
        ],
        'created_at' => $deletedAt,
        'updated_at' => $deletedAt,
    ]);
}

function deletedPosDevice(string $id, string $outletId, string $deletedAt): DeletedModel
{
    return DeletedModel::create([
        'key' => $id,
        'model' => PosDevice::class,
        'values' => [
            'id' => $id,
            'name' => 'Till ' . $id,
            'outlet_id' => $outletId,
            'created_at' => '2025-01-01T00:00:00.000000Z',
            'updated_at' => '2025-01-02T00:00:00.000000Z',
        ],
        'created_at' => $deletedAt,
        'updated_at' => $deletedAt,
    ]);
}

function deletedItemLink(string $outletId, string $itemId, string $deletedAt, string $table = 'item_outlet'): DeletedPivot
{
    return DeletedPivot::create([
        'pivot_table' => $table,
        'parent_model' => Outlet::class,
        'parent_key' => $outletId,
        'related_model' => 'App\Models\Item',
        'related_key' => $itemId,
        'pivot_values' => ['created_at' => '2025-01-01 00:00:00', 'updated_at' => '2025-01-02 00:00:00'],
        'created_at' => $deletedAt,
        'updated_at' => $deletedAt,
    ]);
}

test('it restores the outlet, its pos devices and its links, and clears the deleted records', function () {
    $deletedOutlet = deletedOutlet();
    deletedPosDevice('device-1', 'outlet-1', '2026-09-01 09:59:58');
    deletedItemLink('outlet-1', 'item-1', '2026-09-01 09:59:59');

    $result = app(OutletRestoreService::class)->restore($deletedOutlet);

    expect($result)->toBe(['pos_devices' => 1, 'relationships' => 1, 'skipped' => []]);

    $outlet = DB::table('outlets')->where('id', 'outlet-1')->first();
    expect($outlet->name)->toBe('Main Outlet')
        ->and($outlet->company_id)->toBe('company-1');

    expect(DB::table('pos_devices')->where('id', 'device-1')->where('outlet_id', 'outlet-1')->exists())->toBeTrue()
        ->and(DB::table('item_outlet')->where('item_id', 'item-1')->where('outlet_id', 'outlet-1')->exists())->toBeTrue()
        ->and(DeletedModel::count())->toBe(0)
        ->and(DeletedPivot::count())->toBe(0);
});

test('restored rows get a fresh updated_at so pos devices pick them up on their next sync', function () {
    $deletedOutlet = deletedOutlet();
    deletedPosDevice('device-1', 'outlet-1', '2026-09-01 09:59:58');
    deletedItemLink('outlet-1', 'item-1', '2026-09-01 09:59:59');

    app(OutletRestoreService::class)->restore($deletedOutlet);

    expect(DB::table('outlets')->value('updated_at') > '2026-01-01')->toBeTrue()
        ->and(DB::table('pos_devices')->value('updated_at') > '2026-01-01')->toBeTrue()
        ->and(DB::table('item_outlet')->value('updated_at') > '2026-01-01')->toBeTrue();
});

test('it leaves alone records that were deleted separately or belong to another outlet', function () {
    $deletedOutlet = deletedOutlet();
    deletedPosDevice('device-old', 'outlet-1', '2026-08-01 10:00:00');
    deletedPosDevice('device-other', 'outlet-2', '2026-09-01 09:59:58');
    deletedItemLink('outlet-1', 'item-old', '2026-08-01 10:00:00');
    deletedItemLink('outlet-2', 'item-other', '2026-09-01 09:59:59');

    $result = app(OutletRestoreService::class)->restore($deletedOutlet);

    expect($result['pos_devices'])->toBe(0)
        ->and($result['relationships'])->toBe(0)
        ->and(DB::table('pos_devices')->count())->toBe(0)
        ->and(DB::table('item_outlet')->count())->toBe(0)
        ->and(DeletedModel::count())->toBe(2)
        ->and(DeletedPivot::count())->toBe(2);
});

test('a link that cannot be restored is reported without failing the outlet restore', function () {
    $deletedOutlet = deletedOutlet();
    deletedItemLink('outlet-1', 'item-1', '2026-09-01 09:59:59');
    deletedItemLink('outlet-1', 'item-2', '2026-09-01 09:59:59', 'missing_table');

    $result = app(OutletRestoreService::class)->restore($deletedOutlet);

    expect($result['relationships'])->toBe(1)
        ->and($result['skipped'])->toHaveCount(1)
        ->and($result['skipped'][0])->toContain('missing_table')
        ->and(DB::table('outlets')->where('id', 'outlet-1')->exists())->toBeTrue()
        ->and(DB::table('item_outlet')->count())->toBe(1);
});

test('it refuses to restore an outlet that already exists', function () {
    DB::table('outlets')->insert(['id' => 'outlet-1', 'name' => 'Recreated', 'created_at' => now(), 'updated_at' => now()]);
    $deletedOutlet = deletedOutlet();

    expect(fn() => app(OutletRestoreService::class)->restore($deletedOutlet))
        ->toThrow(RuntimeException::class, 'already exists');

    expect(DeletedModel::count())->toBe(1);
});

test('it refuses to restore an outlet whose company is gone and changes nothing', function () {
    DB::table('companies')->delete();
    $deletedOutlet = deletedOutlet();
    deletedPosDevice('device-1', 'outlet-1', '2026-09-01 09:59:58');

    expect(fn() => app(OutletRestoreService::class)->restore($deletedOutlet))
        ->toThrow(RuntimeException::class, 'company');

    expect(DB::table('outlets')->count())->toBe(0)
        ->and(DB::table('pos_devices')->count())->toBe(0)
        ->and(DeletedModel::count())->toBe(2);
});
