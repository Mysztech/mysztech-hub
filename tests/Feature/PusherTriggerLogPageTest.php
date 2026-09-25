<?php

use App\Broadcasting\TracedPusherBroadcaster;
use App\Events\DataChangeOnServer;
use App\Events\TestEvent;
use App\Filament\Admin\Resources\PusherTriggerLogs\Pages\ListPusherTriggerLogs;
use App\Jobs\RecordPusherTriggerLog;
use App\Models\PusherTriggerLog;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Pusher\ApiErrorException;
use Pusher\Pusher;

/*
 * On the project's normal (pre-migrated Postgres) test database every table
 * already exists and only the rows made here are removed. On a bare SQLite
 * database the few tables involved are created and dropped around each test.
 */

beforeEach(function () {
    $this->createdPermissionTables = false;
    $this->createdLogTable = false;

    if (! Schema::hasTable('permissions')) {
        (require database_path('migrations/2024_05_21_181138_create_permission_tables.php'))->up();
        $this->createdPermissionTables = true;
    }

    if (! Schema::hasTable('pusher_trigger_logs')) {
        (require database_path('migrations/2026_09_18_000000_create_pusher_trigger_logs_table.php'))->up();
        $this->createdLogTable = true;
    }

    if (! Schema::hasColumn('pusher_trigger_logs', 'status')) {
        (require database_path('migrations/2026_09_20_000001_add_status_and_error_to_pusher_trigger_logs_table.php'))->up();
    }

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
    if ($this->createdLogTable) {
        Schema::dropIfExists('pusher_trigger_logs');
    } else {
        PusherTriggerLog::query()->where('category', 'PageTest')->delete();
    }

    if ($this->createdPermissionTables) {
        (require database_path('migrations/2024_05_21_181138_create_permission_tables.php'))->down();
    }

    Auth::guard('admin')->logout();
});

function makePusherLog(array $overrides = []): PusherTriggerLog
{
    return PusherTriggerLog::create($overrides + [
        'event_class' => 'App\Events\DataChangeOnServer',
        'event_name' => 'App\Events\DataChangeOnServer',
        'category' => 'PageTest',
        'channels' => ['private-shift-AAA', 'private-shift-BBB'],
        'payload' => ['modelName' => 'PageTest'],
        'payload_hash' => str_repeat('a', 64),
    ]);
}

/**
 * Point the "reverb" connection at a port nothing listens on, so a real push
 * through Laravel's broadcasting fails without touching any network service.
 */
function useUnreachableReverb(): void
{
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb' => [
            'driver' => 'reverb',
            'key' => 'test-key',
            'secret' => 'test-secret',
            'app_id' => '1',
            'options' => ['host' => '127.0.0.1', 'port' => 1, 'scheme' => 'http', 'useTLS' => false],
            'client_options' => ['connect_timeout' => 2, 'timeout' => 3],
        ],
    ]);

    app(BroadcastManager::class)->purge('reverb');
}

test('the channels column shows the channel names, not empty brackets', function () {
    makePusherLog();

    Livewire::test(ListPusherTriggerLogs::class)
        ->assertSuccessful()
        ->toggleAllTableColumns(true)
        ->assertSee('private-shift-AAA')
        ->assertSee('private-shift-BBB');
});

test('a push that fails is recorded with its channels, error and payload size, and still throws', function () {
    useUnreachableReverb();

    $event = new DataChangeOnServer(['SHIFT1', 'SHIFT2'], ['event' => 'created', 'modelName' => 'PageTest', 'model' => ['id' => 'x']]);

    // ShouldBroadcastNow: Laravel pushes before it runs listeners, so this
    // failure never reached the old wildcard listener at all.
    expect(fn () => event($event))->toThrow(BroadcastException::class, 'Pusher error');

    $log = PusherTriggerLog::query()->where('category', 'PageTest')->firstOrFail();

    expect($log->status)->toBe(PusherTriggerLog::STATUS_FAILED)
        ->and($log->channels)->toBe(['private-shift-SHIFT1', 'private-shift-SHIFT2'])
        ->and($log->event_name)->toBe(DataChangeOnServer::class)
        ->and($log->error_class)->not->toBeNull()
        ->and($log->error_message)->not->toBeEmpty()
        ->and($log->payload_bytes)->toBeGreaterThan(0)
        ->and($log->payload['model'])->toBe(['id' => 'x']);
});

test('a failing Pusher API call is recorded and the original exception is rethrown', function () {
    $pusher = Mockery::mock(Pusher::class);
    $pusher->shouldReceive('trigger')->andThrow(new ApiErrorException('Request entity too large'));

    $broadcaster = new TracedPusherBroadcaster($pusher);

    expect(fn () => $broadcaster->broadcast(['private-shift-Z'], 'SomeEvent', ['modelName' => 'PageTest', 'socket' => 'abc']))
        ->toThrow(BroadcastException::class, 'Request entity too large');

    $log = PusherTriggerLog::query()->where('category', 'PageTest')->firstOrFail();

    expect($log->status)->toBe(PusherTriggerLog::STATUS_FAILED)
        ->and($log->error_message)->toContain('Request entity too large')
        ->and($log->channels)->toBe(['private-shift-Z'])
        // the internal socket id is not part of the app payload
        ->and($log->payload)->toBe(['modelName' => 'PageTest']);
});

test('a push that succeeds is not recorded as a failure', function () {
    $pusher = Mockery::mock(Pusher::class);
    $pusher->shouldReceive('trigger')->once();

    (new TracedPusherBroadcaster($pusher))->broadcast(['private-shift-Z'], 'SomeEvent', ['modelName' => 'PageTest']);

    expect(PusherTriggerLog::query()->where('category', 'PageTest')->count())->toBe(0);
});

test('a huge failed payload is noted instead of stored', function () {
    $pusher = Mockery::mock(Pusher::class);
    $pusher->shouldReceive('trigger')->andThrow(new ApiErrorException('too large'));

    $payload = ['modelName' => 'PageTest', 'blob' => str_repeat('x', 100_000)];

    expect(fn () => (new TracedPusherBroadcaster($pusher))->broadcast(['c'], 'E', $payload))->toThrow(BroadcastException::class);

    $log = PusherTriggerLog::query()->where('category', 'PageTest')->firstOrFail();

    expect($log->payload_bytes)->toBeGreaterThan(100_000)
        ->and($log->payload['_omitted'])->toContain('not stored');
});

test('an event with no channels is logged as not pushed', function () {
    config(['queue.default' => 'sync', 'broadcasting.default' => 'log']);

    // No shift ids -> no channels: BroadcastEvent returns without pushing.
    event(new DataChangeOnServer([], ['event' => 'created', 'modelName' => 'PageTest', 'model' => []]));

    $log = PusherTriggerLog::query()->where('category', 'PageTest')->firstOrFail();

    expect($log->status)->toBe(PusherTriggerLog::STATUS_NO_CHANNELS)
        ->and($log->channels)->toBe([])
        ->and($log->error_message)->toContain('no channels');
});

test('a data-sync broadcast is logged inline without queuing a second job', function () {
    // A queue that discards everything: a row can only exist if it was
    // written inline rather than through a queued job.
    config([
        'queue.connections.void' => ['driver' => 'null'],
        'queue.default' => 'void',
        'broadcasting.default' => 'log',
    ]);

    event(new DataChangeOnServer(['SHIFT1'], ['event' => 'created', 'modelName' => 'PageTest', 'model' => ['id' => 'x']]));

    $log = PusherTriggerLog::query()->where('category', 'PageTest')->firstOrFail();

    expect($log->status)->toBe(PusherTriggerLog::STATUS_TRIGGERED)
        ->and($log->channels)->toBe(['private-shift-SHIFT1']);
});

test('other broadcast events are still logged through the queue', function () {
    Bus::fake([RecordPusherTriggerLog::class]);
    config(['broadcasting.default' => 'log']);

    event(new TestEvent('hello'));

    Bus::assertDispatched(RecordPusherTriggerLog::class);
    Bus::assertNotDispatchedSync(RecordPusherTriggerLog::class);
});

test('failed pushes show on the page with their error, and can be filtered', function () {
    makePusherLog(['status' => PusherTriggerLog::STATUS_FAILED, 'error_class' => 'Pusher\ApiErrorException', 'error_message' => 'Request entity too large', 'payload_hash' => str_repeat('b', 64)]);
    makePusherLog();

    Livewire::test(ListPusherTriggerLogs::class)
        ->assertSuccessful()
        ->assertCountTableRecords(2)
        ->assertSee('Request entity too large')
        ->assertSee('Failed')
        ->filterTable('status', PusherTriggerLog::STATUS_FAILED)
        ->assertCountTableRecords(1);
});

test('the delete all button removes every log, whatever the filters, and refreshes the page', function () {
    makePusherLog(['status' => PusherTriggerLog::STATUS_FAILED, 'payload_hash' => str_repeat('b', 64)]);
    makePusherLog(['payload_hash' => str_repeat('c', 64)]);
    makePusherLog();

    Livewire::test(ListPusherTriggerLogs::class)
        ->assertCountTableRecords(3)
        // only failed ones are listed, but "all" still means all
        ->filterTable('status', PusherTriggerLog::STATUS_FAILED)
        ->assertCountTableRecords(1)
        ->assertActionVisible('deleteAll')
        ->callAction('deleteAll')
        ->assertNotified('Pusher trigger logs deleted')
        ->assertRedirect();

    expect(PusherTriggerLog::query()->count())->toBe(0);
});

test('the delete all confirmation says how many logs will go', function () {
    makePusherLog();
    makePusherLog(['payload_hash' => str_repeat('d', 64)]);

    $page = Livewire::test(ListPusherTriggerLogs::class);
    $action = $page->instance()->getAction('deleteAll');

    expect($action->getModalDescription())->toContain(number_format(PusherTriggerLog::query()->count()).' log(s)')
        ->and($action->isConfirmationRequired())->toBeTrue();
});
