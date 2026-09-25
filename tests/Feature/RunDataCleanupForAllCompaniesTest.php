<?php

use App\Jobs\CleanupCompanyDataJob;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;

// Only the companies table is needed, so it is built in a throwaway in-memory SQLite database
// and the configured connection is never touched.

beforeEach(function () {
    $this->originalConnection = config('database.default');

    config([
        'database.connections.cleanup_all' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ],
        'database.default' => 'cleanup_all',
    ]);
    DB::purge('cleanup_all');

    Schema::create('companies', function ($t) {
        $t->string('id')->primary();
        $t->string('name')->nullable();
    });

    DB::table('companies')->insert([
        ['id' => 'company-a', 'name' => 'A'],
        ['id' => 'company-b', 'name' => 'B'],
        ['id' => 'company-c', 'name' => 'C'],
    ]);

    Model::unsetEventDispatcher();
});

afterEach(function () {
    Model::setEventDispatcher(app('events'));
    config(['database.default' => $this->originalConnection]);
    DB::purge('cleanup_all');
});

function pushedCompanyIds(): array
{
    return Queue::pushed(CleanupCompanyDataJob::class)
        ->map(fn (CleanupCompanyDataJob $job) => explode('|', $job->uniqueId())[0])
        ->unique()
        ->sort()
        ->values()
        ->all();
}

test('it queues a cleanup for every company', function () {
    Queue::fake();

    $this->artisan('data-cleanup:run-all', ['--force' => true])->assertSuccessful();

    expect(pushedCompanyIds())->toBe(['company-a', 'company-b', 'company-c']);
});

test('each company gets one job per configured command', function () {
    config(['data-cleanup.commands' => [
        ['command' => 'test:first', 'company_parameter' => '--company', 'parameters' => []],
        ['command' => 'test:second', 'company_parameter' => '--company', 'parameters' => []],
    ]]);
    Queue::fake();

    $this->artisan('data-cleanup:run-all', ['--force' => true])->assertSuccessful();

    Queue::assertPushed(CleanupCompanyDataJob::class, 6);

    expect(Queue::pushed(CleanupCompanyDataJob::class)->map(fn (CleanupCompanyDataJob $job) => $job->uniqueId())->sort()->values()->all())
        ->toBe([
            'company-a|test:first', 'company-a|test:second',
            'company-b|test:first', 'company-b|test:second',
            'company-c|test:first', 'company-c|test:second',
        ]);
});

test('--company queues only that company', function () {
    Queue::fake();

    $this->artisan('data-cleanup:run-all', ['--company' => 'company-b', '--force' => true])->assertSuccessful();

    expect(pushedCompanyIds())->toBe(['company-b']);
});

test('an unknown company queues nothing', function () {
    Queue::fake();

    $this->artisan('data-cleanup:run-all', ['--company' => 'no-such-company', '--force' => true])->assertSuccessful();

    Queue::assertNothingPushed();
});

test('declining the confirmation queues nothing', function () {
    Queue::fake();

    $this->artisan('data-cleanup:run-all')
        ->expectsConfirmation('Clean up 3 company(ies) (queued)? This deletes data.', 'no')
        ->assertFailed();

    Queue::assertNothingPushed();
});
