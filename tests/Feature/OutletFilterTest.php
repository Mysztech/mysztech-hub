<?php

use App\Filament\Admin\Filters\OutletFilter;
use App\Filament\Admin\Resources\PendingChangeTraces\Pages\ListPendingChangeTraces;
use App\Filament\Admin\Resources\PendingChangeTraces\Pages\StaleChanges;
use App\Filament\Admin\Resources\PusherTriggerLogs\Pages\ListPusherTriggerLogs;
use App\Models\PendingChangeTrace;
use App\Models\PusherTriggerLog;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;

/*
 * The outlet, company, POS device and shift tables are created here with just
 * the columns the filter reads, and dropped afterwards. On a database that
 * already has the real ones (the pre-migrated Postgres) these tests are
 * skipped: they insert bare rows the real schema would not accept.
 */

beforeEach(function () {
    if (Schema::hasTable('outlets') || Schema::hasTable('companies') || Schema::hasTable('pos_devices') || Schema::hasTable('shifts')) {
        $this->markTestSkipped('The real outlet tables exist; this test builds its own.');
    }

    $this->created = [];

    if (! Schema::hasTable('permissions')) {
        (require database_path('migrations/2024_05_21_181138_create_permission_tables.php'))->up();
        $this->created[] = 'permissions';
    }

    if (! Schema::hasTable('pending_change_traces')) {
        (require database_path('migrations/2026_09_20_000000_create_pending_change_traces_table.php'))->up();
        $this->created[] = 'pending_change_traces';
    }

    if (! Schema::hasTable('pusher_trigger_logs')) {
        (require database_path('migrations/2026_09_18_000000_create_pusher_trigger_logs_table.php'))->up();
        $this->created[] = 'pusher_trigger_logs';
    }

    if (! Schema::hasColumn('pusher_trigger_logs', 'status')) {
        (require database_path('migrations/2026_09_20_000001_add_status_and_error_to_pusher_trigger_logs_table.php'))->up();
    }

    Schema::create('companies', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name');
        $table->timestamps();
    });
    Schema::create('outlets', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name');
        $table->string('company_id')->nullable();
        $table->timestamps();
    });
    Schema::create('pos_devices', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('outlet_id')->nullable();
        $table->timestamps();
    });
    Schema::create('shifts', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('outlet_id')->nullable();
        $table->timestamp('closed_at')->nullable();
        $table->timestamps();
    });

    DB::table('companies')->insert([['id' => 'co-1', 'name' => 'Kopi Corp'], ['id' => 'co-2', 'name' => 'Teh Ltd']]);
    // two outlets share a name, in different companies
    DB::table('outlets')->insert([
        ['id' => 'out-a', 'name' => 'Downtown', 'company_id' => 'co-1'],
        ['id' => 'out-b', 'name' => 'Downtown', 'company_id' => 'co-2'],
        ['id' => 'out-c', 'name' => 'Airport', 'company_id' => 'co-1'],
    ]);
    DB::table('pos_devices')->insert([['id' => 'dev-a', 'outlet_id' => 'out-a'], ['id' => 'dev-b', 'outlet_id' => 'out-b']]);

    $user = new class extends User
    {
        public function isAdmin(): bool
        {
            return true;
        }
    };
    $user->id = 1;
    Auth::guard('admin')->setUser($user);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

afterEach(function () {
    foreach (['shifts', 'pos_devices', 'outlets', 'companies'] as $table) {
        Schema::dropIfExists($table);
    }

    foreach (array_reverse($this->created ?? []) as $table) {
        if ($table === 'permissions') {
            (require database_path('migrations/2024_05_21_181138_create_permission_tables.php'))->down();
        } else {
            Schema::dropIfExists($table);
        }
    }

    Auth::guard('admin')->logout();
});

function makeTraceFor(?string $posDeviceId, string $outcome = PendingChangeTrace::OUTCOME_APPLIED, array $meta = []): PendingChangeTrace
{
    return PendingChangeTrace::create([
        'batch_id' => (string) Str::ulid(),
        'change_id' => (string) Str::ulid(),
        'model_name' => 'Sale',
        'model_id' => (string) Str::ulid(),
        'operation' => 'updated',
        'outcome' => $outcome,
        'pos_device_id' => $posDeviceId,
        'meta' => $meta ?: null,
        'created_at' => now(),
    ]);
}

function makeLogFor(array $channels, string $createdAt): PusherTriggerLog
{
    $log = new PusherTriggerLog;
    $log->forceFill([
        'event_class' => 'App\Events\DataChangeOnServer',
        'event_name' => 'App\Events\DataChangeOnServer',
        'category' => 'Sale',
        'channels' => $channels,
        'payload' => ['modelName' => 'Sale'],
        'payload_hash' => hash('sha256', Str::random(20)),
        'created_at' => $createdAt,
        'updated_at' => $createdAt,
    ])->save();

    return $log;
}

test('the outlet list names each outlet with its company and is sorted by name', function () {
    expect(OutletFilter::options())->toBe([
        'out-c' => 'Airport (Kopi Corp)',
        'out-a' => 'Downtown (Kopi Corp)',
        'out-b' => 'Downtown (Teh Ltd)',
    ]);
});

test('sync change traces can be filtered to the outlet of the device that sent them', function () {
    $fromA = makeTraceFor('dev-a');
    $fromB = makeTraceFor('dev-b');
    $noDevice = makeTraceFor(null);

    Livewire::test(ListPendingChangeTraces::class)
        ->assertCountTableRecords(3)
        ->filterTable('outlet', 'out-a')
        ->assertCanSeeTableRecords([$fromA])
        ->assertCanNotSeeTableRecords([$fromB, $noDevice])
        ->filterTable('outlet', 'out-b')
        ->assertCanSeeTableRecords([$fromB])
        ->assertCanNotSeeTableRecords([$fromA, $noDevice])
        // an outlet none of the devices belong to matches nothing
        ->filterTable('outlet', 'out-c')
        ->assertCountTableRecords(0)
        // clearing the filter brings everything back
        ->removeTableFilters()
        ->assertCountTableRecords(3);
});

test('the outlet filter combines with the other trace filters', function () {
    $appliedA = makeTraceFor('dev-a');
    makeTraceFor('dev-a', PendingChangeTrace::OUTCOME_ERROR);
    makeTraceFor('dev-b');

    Livewire::test(ListPendingChangeTraces::class)
        ->filterTable('outlet', 'out-a')
        ->filterTable('outcome', PendingChangeTrace::OUTCOME_APPLIED)
        ->assertCountTableRecords(1)
        ->assertCanSeeTableRecords([$appliedA]);
});

test('the stale changes page can be filtered by outlet too', function () {
    $staleA = makeTraceFor('dev-a', PendingChangeTrace::OUTCOME_STALE_IGNORED, ['staleBySeconds' => 5]);
    $staleB = makeTraceFor('dev-b', PendingChangeTrace::OUTCOME_STALE_IGNORED, ['staleBySeconds' => 5]);

    Livewire::test(StaleChanges::class)
        ->assertCountTableRecords(2)
        ->filterTable('outlet', 'out-a')
        ->assertCanSeeTableRecords([$staleA])
        ->assertCanNotSeeTableRecords([$staleB]);
});

test('pusher trigger logs can be filtered to the outlets whose shifts they were pushed to', function () {
    DB::table('shifts')->insert([
        ['id' => 'SHIFT-A1', 'outlet_id' => 'out-a', 'closed_at' => null],
        ['id' => 'SHIFT-B1', 'outlet_id' => 'out-b', 'closed_at' => null],
        // A closed before the broadcast: it was not a recipient
        ['id' => 'SHIFT-A2', 'outlet_id' => 'out-a', 'closed_at' => '2026-09-20 08:00:00'],
        // A closed after the broadcast: it was still open, so it was a recipient
        ['id' => 'SHIFT-A3', 'outlet_id' => 'out-a', 'closed_at' => '2026-09-20 18:00:00'],
        // B's id starts with the same characters as A's
        ['id' => 'SHIFT-A10', 'outlet_id' => 'out-b', 'closed_at' => null],
    ]);

    $toBoth = makeLogFor(['private-shift-SHIFT-A1', 'private-shift-SHIFT-B1'], '2026-09-20 12:00:00');
    $toBOnly = makeLogFor(['private-shift-SHIFT-B1'], '2026-09-20 12:00:00');
    $toClosedA = makeLogFor(['private-shift-SHIFT-A2'], '2026-09-20 12:00:00');
    $toLaterClosedA = makeLogFor(['private-shift-SHIFT-A3'], '2026-09-20 12:00:00');
    $toSimilarId = makeLogFor(['private-shift-SHIFT-A10'], '2026-09-20 12:00:00');
    $toUser = makeLogFor(['private-App.Models.User.5'], '2026-09-20 12:00:00');

    Livewire::test(ListPusherTriggerLogs::class)
        ->assertCountTableRecords(6)
        ->filterTable('outlet', 'out-a')
        ->assertCanSeeTableRecords([$toBoth, $toLaterClosedA])
        // SHIFT-A10 is another outlet's shift, not a match for SHIFT-A1
        ->assertCanNotSeeTableRecords([$toBOnly, $toClosedA, $toSimilarId, $toUser])
        ->filterTable('outlet', 'out-b')
        ->assertCanSeeTableRecords([$toBoth, $toBOnly, $toSimilarId])
        ->assertCanNotSeeTableRecords([$toClosedA, $toLaterClosedA, $toUser])
        ->removeTableFilters()
        ->assertCountTableRecords(6);
});

test('an outlet with no shifts matches no pusher logs', function () {
    makeLogFor(['private-shift-SOMETHING'], '2026-09-20 12:00:00');

    Livewire::test(ListPusherTriggerLogs::class)
        ->filterTable('outlet', 'out-c')
        ->assertCountTableRecords(0);
});

test('the outlet filter is on both tables with an Outlet select listing the outlets', function () {
    $filters = [
        Livewire::test(ListPendingChangeTraces::class)->instance()->getTable()->getFilter('outlet'),
        Livewire::test(ListPusherTriggerLogs::class)->instance()->getTable()->getFilter('outlet'),
    ];

    foreach ($filters as $filter) {
        expect($filter)->not->toBeNull()
            ->and($filter->getLabel())->toBe('Outlet')
            ->and($filter->getOptions())->toHaveKey('out-a');
    }
});

test('a failing outlet list leaves the log pages working with an empty filter', function () {
    Schema::drop('outlets');

    expect(OutletFilter::options())->toBe([]);

    Livewire::test(ListPendingChangeTraces::class)->assertSuccessful();
    Livewire::test(ListPusherTriggerLogs::class)->assertSuccessful();
});
