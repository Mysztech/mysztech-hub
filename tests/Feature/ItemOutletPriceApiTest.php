<?php

use App\Models\Staff;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;

function outletPriceApiUser(?string $companyId): User
{
    $staff = $companyId === null ? null : (new Staff)->forceFill(['company_id' => $companyId]);

    $relation = Mockery::mock(HasOne::class);
    $relation->shouldReceive('withoutGlobalScopes')->andReturnSelf();
    $relation->shouldReceive('first')->andReturn($staff);

    $user = Mockery::mock(User::class)->makePartial();
    $user->id = '01ARZ3NDEKTSV4RRFFQ69G5FAV';
    $user->shouldReceive('staff')->andReturn($relation);
    $user->setRelation('roles', collect());

    return $user;
}

beforeEach(function () {
    $tables = ['item_outlet_prices', 'item_outlet', 'outlets', 'items'];

    if (collect($tables)->contains(fn (string $table) => Schema::hasTable($table))) {
        $this->markTestSkipped('Real item/outlet tables exist; this test only runs against throwaway tables.');
    }

    Schema::create('items', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->decimal('price', 16, 4)->nullable();
        $table->boolean('variants_enabled')->default(false);
        $table->json('variant_option_json')->nullable();
        $table->timestamps();
    });

    Schema::create('outlets', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('company_id');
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

test('the outlet-price API only returns prices from the authenticated company', function () {
    DB::table('outlets')->insert([
        ['id' => 'outlet-a', 'company_id' => 'company-a', 'name' => 'Outlet A', 'created_at' => now(), 'updated_at' => now()],
        ['id' => 'outlet-b', 'company_id' => 'company-b', 'name' => 'Outlet B', 'created_at' => now(), 'updated_at' => now()],
    ]);
    DB::table('item_outlet_prices')->insert([
        ['id' => 'price-a', 'item_id' => 'item-a', 'outlet_id' => 'outlet-a', 'variant_key' => '', 'selling_price' => 10, 'created_at' => now(), 'updated_at' => now()],
        ['id' => 'price-b', 'item_id' => 'item-b', 'outlet_id' => 'outlet-b', 'variant_key' => '', 'selling_price' => 20, 'created_at' => now(), 'updated_at' => now()],
    ]);

    Sanctum::actingAs(outletPriceApiUser('company-a'));

    $this->getJson('/api/v2/item-outlet-prices/list?take=100')
        ->assertOk()
        ->assertJsonPath('data.0.id', 'price-a')
        ->assertJsonCount(1, 'data');

    $this->getJson('/api/v2/item-outlet-prices/price-b')
        ->assertNotFound();
});

test('the outlet-price API rejects an account without a company', function () {
    Sanctum::actingAs(outletPriceApiUser(null));

    $this->getJson('/api/v2/item-outlet-prices/list')
        ->assertForbidden()
        ->assertJsonPath('message', 'Your account is not linked to a company.');
});

test('the outlet-price backfill copies legacy simple and variant prices without overriding an existing row', function () {
    DB::table('items')->insert([
        [
            'id' => 'item-simple',
            'price' => 12.50,
            'variants_enabled' => false,
            'variant_option_json' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'id' => 'item-variant',
            'price' => null,
            'variants_enabled' => true,
            'variant_option_json' => json_encode([
                ['id' => 'small', 'name' => 'Small', 'price' => 8],
                ['id' => 'large', 'name' => 'Large', 'price' => 10],
                ['id' => 'open', 'name' => 'Open', 'price' => null],
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'id' => 'item-invalid-simple',
            'price' => '1000000000000',
            'variants_enabled' => false,
            'variant_option_json' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'id' => 'item-invalid-variant',
            'price' => null,
            'variants_enabled' => true,
            'variant_option_json' => json_encode([
                ['id' => 'valid', 'name' => 'Valid', 'price' => 7.5],
                ['id' => 'too-large', 'name' => 'Too large', 'price' => '1000000000000'],
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);
    DB::table('item_outlet')->insert([
        ['item_id' => 'item-simple', 'outlet_id' => 'outlet-a', 'created_at' => now(), 'updated_at' => now()],
        ['item_id' => 'item-variant', 'outlet_id' => 'outlet-a', 'created_at' => now(), 'updated_at' => now()],
        ['item_id' => 'item-invalid-simple', 'outlet_id' => 'outlet-a', 'created_at' => now(), 'updated_at' => now()],
        ['item_id' => 'item-invalid-variant', 'outlet_id' => 'outlet-a', 'created_at' => now(), 'updated_at' => now()],
    ]);
    DB::table('item_outlet_prices')->insert([
        ['id' => 'existing-small', 'item_id' => 'item-variant', 'outlet_id' => 'outlet-a', 'variant_key' => 'small', 'selling_price' => 9, 'created_at' => now(), 'updated_at' => now()],
    ]);

    $migration = require database_path('migrations/2026_10_24_000000_backfill_existing_item_prices_to_outlet_prices.php');
    $migration->up();

    expect(DB::table('item_outlet_prices')
        ->where('item_id', 'item-simple')
        ->where('outlet_id', 'outlet-a')
        ->where('variant_key', '')
        ->value('selling_price'))->toEqual('12.5000')
        ->and(DB::table('item_outlet_prices')
            ->where('item_id', 'item-variant')
            ->where('outlet_id', 'outlet-a')
            ->where('variant_key', 'small')
            ->value('selling_price'))->toEqual('9.0000')
        ->and(DB::table('item_outlet_prices')
            ->where('item_id', 'item-variant')
            ->where('outlet_id', 'outlet-a')
            ->where('variant_key', 'large')
            ->value('selling_price'))->toEqual('10.0000')
        ->and(DB::table('item_outlet_prices')
            ->where('item_id', 'item-invalid-variant')
            ->where('variant_key', 'valid')
            ->value('selling_price'))->toEqual('7.5000')
        ->and(DB::table('item_outlet_prices')->where('variant_key', 'open')->exists())->toBeFalse()
        ->and(DB::table('item_outlet_prices')->where('item_id', 'item-invalid-simple')->exists())->toBeFalse()
        ->and(DB::table('item_outlet_prices')->where('variant_key', 'too-large')->exists())->toBeFalse();
});
