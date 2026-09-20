<?php

use App\Jobs\DeleteCompanySalesJob;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;

// Only the few tables involved are built, in a throwaway in-memory SQLite database, so the
// configured connection is never touched. Model events are switched off so a delete doesn't
// fan out into the data-sync pipeline, which isn't under test here.

beforeEach(function () {
    $this->originalConnection = config('database.default');

    config([
        'database.connections.delete_all_sales' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ],
        'database.default' => 'delete_all_sales',
    ]);
    DB::purge('delete_all_sales');

    Schema::create('companies', function ($t) {
        $t->string('id')->primary();
        $t->string('name')->nullable();
    });
    Schema::create('outlets', function ($t) {
        $t->string('id')->primary();
        $t->string('company_id')->nullable();
    });
    Schema::create('sales', function ($t) {
        $t->string('id')->primary();
        $t->string('outlet_id')->nullable();
    });
    Schema::create('sale_items', function ($t) {
        $t->string('id')->primary();
        $t->string('sale_id')->nullable();
    });

    DB::table('companies')->insert([['id' => 'company-a'], ['id' => 'company-b']]);
    DB::table('outlets')->insert([
        ['id' => 'outlet-a1', 'company_id' => 'company-a'],
        ['id' => 'outlet-a2', 'company_id' => 'company-a'],
        ['id' => 'outlet-b1', 'company_id' => 'company-b'],
    ]);
    DB::table('sales')->insert([
        ['id' => 'sale-a1', 'outlet_id' => 'outlet-a1'],
        ['id' => 'sale-a2', 'outlet_id' => 'outlet-a2'],
        ['id' => 'sale-b1', 'outlet_id' => 'outlet-b1'],
    ]);
    DB::table('sale_items')->insert([
        ['id' => 'item-a1', 'sale_id' => 'sale-a1'],
        ['id' => 'item-a2', 'sale_id' => 'sale-a2'],
        ['id' => 'item-b1', 'sale_id' => 'sale-b1'],
    ]);

    Model::unsetEventDispatcher();
});

afterEach(function () {
    Model::setEventDispatcher(app('events'));
    config(['database.default' => $this->originalConnection]);
    DB::purge('delete_all_sales');
});

function remainingSaleIds(): array
{
    return DB::table('sales')->orderBy('id')->pluck('id')->all();
}

function remainingSaleItemIds(): array
{
    return DB::table('sale_items')->orderBy('id')->pluck('id')->all();
}

function queuedSalesDeletionCompanyIds(): array
{
    return Queue::pushed(DeleteCompanySalesJob::class)
        ->map(fn (DeleteCompanySalesJob $job) => $job->uniqueId())
        ->sort()
        ->values()
        ->all();
}

test('the job deletes a company\'s sales and their items and leaves other companies alone', function () {
    (new DeleteCompanySalesJob('company-a'))->handle();

    expect(remainingSaleIds())->toBe(['sale-b1'])
        ->and(remainingSaleItemIds())->toBe(['item-b1']);
});

test('the command queues one job per company once the phrase is typed', function () {
    Queue::fake();

    $this->artisan('sales:delete-all')
        ->expectsQuestion('Type "DELETE ALL SALES" to continue', 'DELETE ALL SALES')
        ->assertSuccessful();

    expect(queuedSalesDeletionCompanyIds())->toBe(['company-a', 'company-b'])
        ->and(remainingSaleIds())->toHaveCount(3);
});

test('a wrong confirmation phrase queues and deletes nothing', function () {
    Queue::fake();

    $this->artisan('sales:delete-all')
        ->expectsQuestion('Type "DELETE ALL SALES" to continue', 'yes')
        ->assertFailed();

    Queue::assertNothingPushed();
    expect(remainingSaleIds())->toHaveCount(3);
});

test('--company queues only that company', function () {
    Queue::fake();

    $this->artisan('sales:delete-all', ['--company' => 'company-b', '--force' => true])->assertSuccessful();

    expect(queuedSalesDeletionCompanyIds())->toBe(['company-b']);
});

test('--sync deletes inline without queueing', function () {
    Queue::fake();

    $this->artisan('sales:delete-all', ['--company' => 'company-a', '--force' => true, '--sync' => true])->assertSuccessful();

    Queue::assertNothingPushed();
    expect(remainingSaleIds())->toBe(['sale-b1']);
});

test('--dry-run counts and deletes nothing', function () {
    Queue::fake();

    $this->artisan('sales:delete-all', ['--dry-run' => true])->assertSuccessful();

    Queue::assertNothingPushed();
    expect(remainingSaleIds())->toHaveCount(3)
        ->and(remainingSaleItemIds())->toHaveCount(3);
});
