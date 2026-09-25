<?php

use App\Http\Resources\v1\SaleResource;
use App\Models\Sale;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

const SALE_JSON_COLUMNS = ['sale_items', 'sale_modifiers', 'sale_modifier_options'];

beforeEach(function () {
    // Only the columns these tests touch; created when missing so the file
    // also passes against a pre-migrated database.
    if (! Schema::hasTable('sales')) {
        Schema::create('sales', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasColumn('sales', 'sale_items')) {
        (require database_path('migrations/2026_09_22_100000_add_sale_json_columns_to_sales_table.php'))->up();
    }
});

it('adds the json columns to the sales table', function (string $column) {
    expect(Schema::hasColumn('sales', $column))->toBeTrue();
})->with(SALE_JSON_COLUMNS);

it('stores and returns each json column on the sale model', function (string $column) {
    $payload = [['id' => '1', 'name' => 'Coffee', 'nested' => ['a' => 1, 'b' => [true, null]]]];

    $sale = Sale::withoutGlobalScopes()->create([
        'id' => (string) str()->ulid(),
        $column => $payload,
    ]);

    expect(Sale::withoutGlobalScopes()->find($sale->id)->{$column})->toBe($payload);
})->with(SALE_JSON_COLUMNS);

it('returns the json columns as encoded strings in the sale api resource', function () {
    $sale = Sale::withoutGlobalScopes()->create([
        'id' => (string) str()->ulid(),
        'sale_items' => [['id' => 'a']],
        'sale_modifiers' => [['id' => 'b']],
        'sale_modifier_options' => [['id' => 'c']],
    ]);
    $bare = Sale::withoutGlobalScopes()->create(['id' => (string) str()->ulid()]);

    $request = Request::create('/');
    $data = (new SaleResource($sale->fresh()))->toArray($request);
    $bareData = (new SaleResource($bare->fresh()))->toArray($request);

    expect($data['sale_items'])->toBe('[{"id":"a"}]')
        ->and($data['sale_modifiers'])->toBe('[{"id":"b"}]')
        ->and($data['sale_modifier_options'])->toBe('[{"id":"c"}]')
        ->and($bareData['sale_items'])->toBeNull()
        ->and($bareData['sale_modifiers'])->toBeNull()
        ->and($bareData['sale_modifier_options'])->toBeNull();
});
