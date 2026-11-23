<?php

use App\Http\Controllers\api\v1\ItemController;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function itemListApiUser(): User
{
    $staff = new Staff(['company_id' => 'company-a']);
    $relation = Mockery::mock(HasOne::class);
    $relation->shouldReceive('withoutGlobalScopes')->andReturnSelf();
    $relation->shouldReceive('first')->andReturn($staff);

    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('staff')->andReturn($relation);
    $user->shouldReceive('isAdmin')->andReturn(false);
    $user->setRelation('roles', collect());

    return $user;
}

function itemListResponse(int $page): array
{
    $request = Request::create('/items/list', 'GET', ['page' => $page, 'take' => 1]);
    $request->headers->set('outlet-id', 'outlet-a');
    $request->headers->set('pos-device-id', 'device-a');
    $request->headers->set('last-sync-at', '2026-01-01 00:00:00');
    app()->instance('request', $request);

    return app(ItemController::class)->list()->getData(true);
}

beforeEach(function () {
    $tables = ['items', 'outlets', 'item_outlet'];

    if (collect($tables)->contains(fn (string $table) => Schema::hasTable($table))) {
        $this->markTestSkipped('Real item tables exist; this test only runs against throwaway tables.');
    }

    Schema::create('items', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name')->nullable();
        $table->string('category_id')->nullable();
        $table->boolean('variants_enabled')->default(false);
        $table->boolean('tracking_enabled')->default(false);
        $table->boolean('outlet_pricing_enabled')->default(false);
        $table->boolean('packaging_enabled')->default(false);
        $table->json('variant_option_json')->nullable();
        $table->string('barcode')->nullable();
        $table->text('description')->nullable();
        $table->string('sold_by')->nullable();
        $table->string('unit')->nullable();
        $table->string('sku')->nullable();
        $table->decimal('price', 16, 4)->nullable();
        $table->decimal('cost', 16, 4)->nullable();
        $table->string('item_representation_id')->nullable();
        $table->string('inventory_id')->nullable();
        $table->timestamps();
    });

    Schema::create('outlets', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('company_id');
        $table->timestamps();
    });

    Schema::create('item_outlet', function (Blueprint $table) {
        $table->string('item_id');
        $table->string('outlet_id');
        $table->timestamps();
    });

    DB::table('outlets')->insert(['id' => 'outlet-a', 'company_id' => 'company-a']);
    DB::table('items')->insert([
        ['id' => 'item-a', 'name' => 'A', 'updated_at' => '2026-01-02 00:00:00'],
        ['id' => 'item-b', 'name' => 'B', 'updated_at' => '2026-01-03 00:00:00'],
        ['id' => 'item-old', 'name' => 'Old', 'updated_at' => '2025-12-31 00:00:00'],
    ]);
    DB::table('item_outlet')->insert([
        ['item_id' => 'item-a', 'outlet_id' => 'outlet-a'],
        ['item_id' => 'item-a', 'outlet_id' => 'outlet-a'],
        ['item_id' => 'item-b', 'outlet_id' => 'outlet-a'],
        ['item_id' => 'item-old', 'outlet_id' => 'outlet-a'],
    ]);

    auth()->guard('api')->setUser(itemListApiUser());
    auth()->shouldUse('api');
});

afterEach(function () {
    foreach (['item_outlet', 'outlets', 'items'] as $table) {
        Schema::dropIfExists($table);
    }
});

it('returns each synced outlet item once and paginates it by id', function () {
    $counts = DB::table('items')
        ->whereExists(function ($query) {
            $query->selectRaw('1')
                ->from('item_outlet')
                ->whereColumn('item_outlet.item_id', 'items.id')
                ->where('item_outlet.outlet_id', 'outlet-a');
        })
        ->where('updated_at', '>', '2026-01-01 00:00:00')
        ->selectRaw('COUNT(*) AS rows_returned, COUNT(DISTINCT items.id) AS unique_item_ids')
        ->first();

    $firstPage = itemListResponse(1);
    $secondPage = itemListResponse(2);

    expect((int) $counts->rows_returned)->toBe(2)
        ->and((int) $counts->unique_item_ids)->toBe(2)
        ->and($firstPage['paginator'])->toMatchArray(['total' => 2, 'lastPage' => 2])
        ->and($firstPage['data'][0]['id'])->toBe('item-a')
        ->and($secondPage['data'][0]['id'])->toBe('item-b');
});
