<?php

use App\Filament\Customer\Resources\ImportResource;
use App\Listeners\UpdateImportProcessingStatus;
use App\Models\Item;
use App\Providers\DataSyncServiceProvider;
use App\Services\DataChangeEventService;
use Filament\Actions\Imports\Events\ImportCompleted;
use Filament\Actions\Imports\Events\ImportStarted;
use Filament\Actions\Imports\Models\FailedImportRow;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * On the project's normal (pre-migrated Postgres) test database the tables already
 * exist. On a bare SQLite database the two import tables are created and dropped
 * around each test.
 */

beforeEach(function () {
    $this->createdTables = [];

    // imports.user_id has a foreign key to users, which SQLite enforces.
    if (! Schema::hasTable('users')) {
        Schema::create('users', fn ($table) => $table->id());
        $this->createdTables[] = 'users';
    }

    if (! Schema::hasTable('imports')) {
        (require database_path('migrations/2025_01_09_114635_create_imports_table.php'))->up();
        (require database_path('migrations/2026_09_21_000000_add_processing_status_to_imports_table.php'))->up();
        array_unshift($this->createdTables, 'imports');
    }

    if (! Schema::hasTable('failed_import_rows')) {
        (require database_path('migrations/2025_01_09_114637_create_failed_import_rows_table.php'))->up();
        array_unshift($this->createdTables, 'failed_import_rows');
    }
});

afterEach(function () {
    foreach ($this->createdTables as $table) {
        Schema::dropIfExists($table);
    }
});

function makeImport(array $attributes = []): Import
{
    return Import::create(array_merge([
        'file_name' => 'items.csv',
        'file_path' => 'imports/items.csv',
        'importer' => 'App\\Filament\\Imports\\ItemImporter',
        'total_rows' => 10,
        'processed_rows' => 0,
        'successful_rows' => 0,
    ], $attributes));
}

it('reports the status of an import', function (array $attributes, string $expected) {
    expect(ImportResource::statusOf(new Import($attributes)))->toBe($expected);
})->with([
    'not started' => [['processing_status' => 'pending', 'processed_rows' => 0], 'pending'],
    'no status yet' => [['processed_rows' => 0], 'pending'],
    'running' => [['processing_status' => 'processing', 'processed_rows' => 0], 'processing'],
    'some rows done' => [['processing_status' => 'pending', 'processed_rows' => 4], 'processing'],
    'finished' => [['processing_status' => 'completed', 'completed_at' => now()], 'completed'],
    'finished without the status set' => [['processing_status' => 'processing', 'completed_at' => now()], 'completed'],
    'every row failed' => [['processing_status' => 'failed', 'completed_at' => now()], 'failed'],
    'cancelled' => [['processing_status' => 'cancelled'], 'cancelled'],
]);

it('marks an import as processing when it starts', function () {
    $import = makeImport();

    (new UpdateImportProcessingStatus)->handleStarted(new ImportStarted($import, [], []));

    expect($import->fresh()->processing_status)->toBe('processing')
        ->and($import->fresh()->processed_at)->not->toBeNull();
});

it('marks an import completed, or failed when every row failed', function (int $total, int $successful, string $expected) {
    $import = makeImport(['total_rows' => $total, 'processed_rows' => $total, 'successful_rows' => $successful, 'processing_status' => 'processing']);

    (new UpdateImportProcessingStatus)->handleCompleted(new ImportCompleted($import, [], []));

    expect($import->fresh()->processing_status)->toBe($expected);
})->with([
    'all succeeded' => [10, 10, 'completed'],
    'some failed' => [10, 7, 'completed'],
    'all failed' => [10, 0, 'failed'],
    'empty file' => [0, 0, 'completed'],
]);

it('uses the latest counters even when the event carries a stale import', function () {
    $import = makeImport(['total_rows' => 5, 'successful_rows' => 0, 'processing_status' => 'processing']);
    $stale = Import::find($import->id);

    Import::whereKey($import->id)->update(['processed_rows' => 5, 'successful_rows' => 5]);

    (new UpdateImportProcessingStatus)->handleCompleted(new ImportCompleted($stale, [], []));

    expect($import->fresh()->processing_status)->toBe('completed');
});

it('lists only real failures, not the activity that older imports logged', function () {
    $import = makeImport();

    foreach ([
        ['data' => ['Item Name' => 'No type'], 'validation_error' => 'plain failure'],
        ['data' => ['type' => 'error', 'item_name' => 'Old error'], 'validation_error' => 'Row 4: old failure'],
        ['data' => ['type' => 'created', 'item_name' => 'New'], 'validation_error' => 'Row 2 CREATED: New'],
        ['data' => ['type' => 'updated', 'item_name' => 'Changed'], 'validation_error' => 'Row 3 UPDATED: Changed'],
        ['data' => ['type' => 'warning'], 'validation_error' => 'Row 5 WARNING: Taxes not found'],
    ] as $row) {
        FailedImportRow::create(array_merge(['import_id' => $import->id], $row));
    }

    expect(ImportResource::failedRows($import)->pluck('validation_error')->all())
        ->toBe(['plain failure', 'Row 4: old failure']);
});

it('does not queue a broadcast for changes made while sync is suppressed', function () {
    $pending = new ReflectionProperty(DataSyncServiceProvider::class, 'pendingModelEvents');
    $registered = new ReflectionProperty(DataSyncServiceProvider::class, 'flushRegistered');
    $dispatch = new ReflectionMethod(DataSyncServiceProvider::class, 'dispatchDataChangeEvent');
    $provider = new DataSyncServiceProvider(app());
    $item = new Item(['name' => 'Coffee']);
    $item->id = '01JITEM00000000000000000000';

    // A held-open transaction defers DB::afterCommit, which is how a queued import chunk behaves.
    DB::beginTransaction();

    try {
        DataChangeEventService::withoutSync(fn () => $dispatch->invoke($provider, $item, 'created'));

        expect($pending->getValue())->toBe([])
            ->and($registered->getValue())->toBeFalse();

        // Not suppressed: the same change is queued for broadcast after commit.
        $dispatch->invoke($provider, $item, 'created');

        expect($pending->getValue())->toHaveCount(1);
    } finally {
        DB::rollBack();
        $pending->setValue(null, []);
        $registered->setValue(null, false);
    }
});

it('restores the previous suppression state after withoutSync', function () {
    expect(DataChangeEventService::isSuppressed())->toBeFalse();

    DataChangeEventService::withoutSync(function () {
        expect(DataChangeEventService::isSuppressed())->toBeTrue();

        DataChangeEventService::withoutSync(fn () => expect(DataChangeEventService::isSuppressed())->toBeTrue());

        expect(DataChangeEventService::isSuppressed())->toBeTrue();
    });

    expect(DataChangeEventService::isSuppressed())->toBeFalse();

    try {
        DataChangeEventService::withoutSync(fn () => throw new RuntimeException('boom'));
    } catch (RuntimeException) {
    }

    expect(DataChangeEventService::isSuppressed())->toBeFalse();
});
