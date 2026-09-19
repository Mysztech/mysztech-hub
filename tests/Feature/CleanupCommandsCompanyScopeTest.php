<?php

use App\Models\Sale;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// The real migrations are PostgreSQL-flavoured, so these tests build only the few tables the
// two commands read, in a throwaway in-memory SQLite database. Model events are switched off so
// saving a Sale/Table doesn't fan out into the data-sync pipeline, which is not under test here.

beforeEach(function () {
    $this->originalConnection = config('database.default');

    config([
        'database.connections.cleanup_scope' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ],
        'database.default' => 'cleanup_scope',
    ]);
    DB::purge('cleanup_scope');

    Schema::create('outlets', function ($t) {
        $t->string('id')->primary();
        $t->string('company_id')->nullable();
    });
    Schema::create('sales', function ($t) {
        $t->string('id')->primary();
        $t->string('outlet_id')->nullable();
        $t->string('table_id')->nullable();
        $t->string('table_name')->nullable();
        $t->string('predefined_order_id')->nullable();
        $t->double('total_price')->nullable();
        $t->timestamp('charged_at')->nullable();
        $t->timestamps();
    });
    Schema::create('sale_items', function ($t) {
        $t->string('id')->primary();
        $t->string('sale_id')->nullable();
    });
    Schema::create('tables', function ($t) {
        $t->string('id')->primary();
        $t->string('outlet_id')->nullable();
        $t->string('sale_id')->nullable();
        $t->integer('status')->nullable();
        $t->timestamps();
    });

    DB::table('outlets')->insert([
        ['id' => 'outlet-a1', 'company_id' => 'company-a'],
        ['id' => 'outlet-a2', 'company_id' => 'company-a'],
        ['id' => 'outlet-b1', 'company_id' => 'company-b'],
    ]);

    Model::unsetEventDispatcher();
});

afterEach(function () {
    Model::setEventDispatcher(app('events'));
    config(['database.default' => $this->originalConnection]);
    DB::purge('cleanup_scope');
});

function insertSale(string $id, string $outletId, array $attributes = []): void
{
    DB::table('sales')->insert($attributes + [
        'id' => $id,
        'outlet_id' => $outletId,
        'created_at' => '2026-01-01 10:00:00',
        'updated_at' => '2026-01-01 10:00:00',
    ]);
}

function saleIds(): array
{
    return DB::table('sales')->orderBy('id')->pluck('id')->all();
}

test('sales:cleanup-duplicates with --company only removes that company\'s duplicates', function () {
    // Each company has an older and a newer sale on the same table.
    insertSale('a-old', 'outlet-a1', ['table_id' => 'table-a', 'created_at' => '2026-01-01 10:00:00']);
    insertSale('a-new', 'outlet-a1', ['table_id' => 'table-a', 'created_at' => '2026-01-01 11:00:00']);
    insertSale('b-old', 'outlet-b1', ['table_id' => 'table-b', 'created_at' => '2026-01-01 10:00:00']);
    insertSale('b-new', 'outlet-b1', ['table_id' => 'table-b', 'created_at' => '2026-01-01 11:00:00']);

    $this->artisan('sales:cleanup-duplicates', ['--company' => 'company-a'])->assertSuccessful();

    expect(saleIds())->toBe(['a-new', 'b-new', 'b-old']);
});

test('sales:cleanup-duplicates never lets another company\'s newer sale mark a sale as a duplicate', function () {
    // Corrupt data: two companies' sales share one table_id.
    insertSale('a-old', 'outlet-a1', ['table_id' => 'shared', 'created_at' => '2026-01-01 10:00:00']);
    insertSale('b-new', 'outlet-b1', ['table_id' => 'shared', 'created_at' => '2026-01-01 11:00:00']);

    $this->artisan('sales:cleanup-duplicates', ['--company' => 'company-a'])->assertSuccessful();

    expect(saleIds())->toBe(['a-old', 'b-new']);
});

test('sales:cleanup-duplicates without --company still cleans every company', function () {
    insertSale('a-old', 'outlet-a1', ['table_id' => 'table-a', 'created_at' => '2026-01-01 10:00:00']);
    insertSale('a-new', 'outlet-a1', ['table_id' => 'table-a', 'created_at' => '2026-01-01 11:00:00']);
    insertSale('b-old', 'outlet-b1', ['table_id' => 'table-b', 'created_at' => '2026-01-01 10:00:00']);
    insertSale('b-new', 'outlet-b1', ['table_id' => 'table-b', 'created_at' => '2026-01-01 11:00:00']);

    $this->artisan('sales:cleanup-duplicates')->assertSuccessful();

    expect(saleIds())->toBe(['a-new', 'b-new']);
});

test('an unknown company cleans nothing instead of everything', function () {
    insertSale('a-old', 'outlet-a1', ['table_id' => 'table-a', 'created_at' => '2026-01-01 10:00:00']);
    insertSale('a-new', 'outlet-a1', ['table_id' => 'table-a', 'created_at' => '2026-01-01 11:00:00']);

    $this->artisan('sales:cleanup-duplicates', ['--company' => 'no-such-company'])->assertSuccessful();

    expect(saleIds())->toBe(['a-new', 'a-old']);
});

test('sales:cleanup-table-data with --company only repairs that company\'s sales and tables', function () {
    // A sale pointing at a table that doesn't exist, and a table pointing at a sale that doesn't.
    insertSale('a-sale', 'outlet-a2', ['table_id' => 'gone', 'table_name' => 'T1']);
    insertSale('b-sale', 'outlet-b1', ['table_id' => 'gone', 'table_name' => 'T1']);
    DB::table('tables')->insert([
        ['id' => 'a-table', 'outlet_id' => 'outlet-a1', 'sale_id' => 'missing', 'status' => 1],
        ['id' => 'b-table', 'outlet_id' => 'outlet-b1', 'sale_id' => 'missing', 'status' => 1],
    ]);

    $this->artisan('sales:cleanup-table-data', ['--company' => 'company-a'])->assertSuccessful();

    expect(DB::table('sales')->where('id', 'a-sale')->first())
        ->table_id->toBeNull()
        ->table_name->toBeNull()
        ->and(DB::table('sales')->where('id', 'b-sale')->first())
        ->table_id->toBe('gone')
        ->table_name->toBe('T1')
        ->and(DB::table('tables')->where('id', 'a-table')->first())
        ->sale_id->toBeNull()
        ->status->toBe(2)
        ->and(DB::table('tables')->where('id', 'b-table')->first())
        ->sale_id->toBe('missing')
        ->status->toBe(1);
});

test('sales:cleanup-table-data without --company still repairs every company', function () {
    insertSale('a-sale', 'outlet-a1', ['table_id' => 'gone', 'table_name' => 'T1']);
    insertSale('b-sale', 'outlet-b1', ['table_id' => 'gone', 'table_name' => 'T1']);

    $this->artisan('sales:cleanup-table-data')->assertSuccessful();

    expect(Sale::query()->whereNotNull('table_id')->count())->toBe(0);
});
