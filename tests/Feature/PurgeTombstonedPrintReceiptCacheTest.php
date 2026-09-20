<?php

use App\Models\PrintReceiptCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// The real migrations are PostgreSQL-flavoured, so this builds only the tables the command reads
// in a throwaway in-memory SQLite database and never touches the configured connection. Model events
// are switched off so a delete doesn't fan out into the data-sync pipeline, which isn't under test.

beforeEach(function () {
    $this->originalConnection = config('database.default');

    config([
        'database.connections.purge_tombstoned' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ],
        'database.default' => 'purge_tombstoned',
    ]);
    DB::purge('purge_tombstoned');

    Schema::create('outlets', function ($t) {
        $t->string('id')->primary();
        $t->string('company_id')->nullable();
    });
    Schema::create('print_receipt_cache', function ($t) {
        $t->string('id')->primary();
        $t->string('outlet_id')->nullable();
        $t->string('status')->nullable();
        $t->timestamps();
    });
    (require database_path('migrations/2025_11_11_022842_create_deleted_models_table.php'))->up();

    DB::table('outlets')->insert([
        ['id' => 'outlet-a', 'company_id' => 'company-a'],
        ['id' => 'outlet-b', 'company_id' => 'company-b'],
    ]);

    Model::unsetEventDispatcher();
});

afterEach(function () {
    Model::setEventDispatcher(app('events'));
    config(['database.default' => $this->originalConnection]);
    DB::purge('purge_tombstoned');
});

function insertReceiptCache(string $id, string $outletId): void
{
    DB::table('print_receipt_cache')->insert([
        'id' => $id,
        'outlet_id' => $outletId,
        'created_at' => '2026-01-01 10:00:00',
        'updated_at' => '2026-01-01 10:00:00',
    ]);
}

function insertReceiptCacheTombstone(string $id): void
{
    DB::table('deleted_models')->insert([
        'key' => $id,
        'model' => PrintReceiptCache::class,
        'values' => json_encode(['id' => $id]),
        'created_at' => '2026-01-02 10:00:00',
        'updated_at' => '2026-01-02 10:00:00',
    ]);
}

function receiptCacheIds(): array
{
    return DB::table('print_receipt_cache')->orderBy('id')->pluck('id')->all();
}

test('rows that still exist despite a tombstone are deleted without a second tombstone', function () {
    insertReceiptCache('stuck', 'outlet-a');
    insertReceiptCache('live', 'outlet-a');
    insertReceiptCacheTombstone('stuck');

    $this->artisan('print-receipt-cache:purge-tombstoned')->assertSuccessful();

    expect(receiptCacheIds())->toBe(['live'])
        ->and(DB::table('deleted_models')->where('model', PrintReceiptCache::class)->pluck('key')->all())->toBe(['stuck']);
});

test('the existing tombstone is touched so devices pull the deletion again', function () {
    insertReceiptCache('stuck', 'outlet-a');
    insertReceiptCacheTombstone('stuck');

    $this->artisan('print-receipt-cache:purge-tombstoned')->assertSuccessful();

    expect(DB::table('deleted_models')->where('key', 'stuck')->value('updated_at'))->not->toBe('2026-01-02 10:00:00');
});

test('--dry-run deletes nothing', function () {
    insertReceiptCache('stuck', 'outlet-a');
    insertReceiptCacheTombstone('stuck');

    $this->artisan('print-receipt-cache:purge-tombstoned', ['--dry-run' => true])->assertSuccessful();

    expect(receiptCacheIds())->toBe(['stuck'])
        ->and(DB::table('deleted_models')->where('key', 'stuck')->value('updated_at'))->toBe('2026-01-02 10:00:00');
});

test('a tombstone for another model does not delete a row with the same id', function () {
    insertReceiptCache('shared-id', 'outlet-a');
    DB::table('deleted_models')->insert([
        'key' => 'shared-id',
        'model' => 'App\\Models\\Sale',
        'values' => json_encode(['id' => 'shared-id']),
        'created_at' => '2026-01-02 10:00:00',
        'updated_at' => '2026-01-02 10:00:00',
    ]);

    $this->artisan('print-receipt-cache:purge-tombstoned')->assertSuccessful();

    expect(receiptCacheIds())->toBe(['shared-id']);
});

test('--company only purges that company\'s rows', function () {
    insertReceiptCache('a-stuck', 'outlet-a');
    insertReceiptCache('b-stuck', 'outlet-b');
    insertReceiptCacheTombstone('a-stuck');
    insertReceiptCacheTombstone('b-stuck');

    $this->artisan('print-receipt-cache:purge-tombstoned', ['--company' => 'company-a'])->assertSuccessful();

    expect(receiptCacheIds())->toBe(['b-stuck']);
});
