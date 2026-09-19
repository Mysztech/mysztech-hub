<?php

use App\Filament\Admin\Resources\PendingChangeTraces\Pages\ListPendingChangeTraces;
use App\Filament\Admin\Resources\PendingChangeTraces\Pages\RepeatedPendingChanges;
use App\Filament\Admin\Resources\PendingChangeTraces\Pages\StaleChanges;
use App\Filament\Admin\Resources\PendingChangeTraces\PendingChangeTraceResource;
use App\Models\PendingChangeTrace;
use App\Models\User;
use App\Services\PendingChangeTraceReport;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    $this->createdTable = false;
    $this->createdPermissionTables = false;

    // The panel's user/permission checks read the Spatie tables.
    if (! Schema::hasTable('permissions')) {
        (require database_path('migrations/2024_05_21_181138_create_permission_tables.php'))->up();
        $this->createdPermissionTables = true;
    }

    if (! Schema::hasTable('pending_change_traces')) {
        (require database_path('migrations/2026_09_20_000000_create_pending_change_traces_table.php'))->up();
        $this->createdTable = true;
    }

    $this->repeatedId = (string) Str::ulid();
    $this->onceId = (string) Str::ulid();

    // Same record deleted three times over two batches (one change re-sent),
    // and another record deleted once.
    $batchA = (string) Str::ulid();
    $batchB = (string) Str::ulid();

    foreach ([
        [$batchA, 'change-1', PendingChangeTrace::OUTCOME_APPLIED],
        [$batchB, 'change-1', PendingChangeTrace::OUTCOME_ALREADY_DELETED],
        [$batchB, 'change-2', PendingChangeTrace::OUTCOME_DUPLICATE_TOMBSTONE],
    ] as [$batch, $changeId, $outcome]) {
        PendingChangeTrace::create([
            'batch_id' => $batch,
            'change_id' => $changeId,
            'model_name' => 'PrintReceiptCache',
            'model_id' => $this->repeatedId,
            'operation' => 'deleted',
            'outcome' => $outcome,
            'token_id' => $changeId === 'change-1' ? '11' : '12',
            'created_at' => now(),
        ]);
    }

    PendingChangeTrace::create([
        'batch_id' => $batchA,
        'change_id' => 'change-9',
        'model_name' => 'PrintReceiptCache',
        'model_id' => $this->onceId,
        'operation' => 'deleted',
        'outcome' => PendingChangeTrace::OUTCOME_APPLIED,
        'created_at' => now(),
    ]);

    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

afterEach(function () {
    if ($this->createdPermissionTables) {
        (require database_path('migrations/2024_05_21_181138_create_permission_tables.php'))->down();
    }

    if ($this->createdTable) {
        Schema::dropIfExists('pending_change_traces');
    } else {
        PendingChangeTrace::query()->whereIn('model_id', [$this->repeatedId, $this->onceId])->delete();
    }

    Auth::guard('admin')->logout();
});

function actAsTraceAdmin(bool $superAdmin = true): void
{
    $user = new class extends User
    {
        public bool $superAdmin = true;

        public function isAdmin(): bool
        {
            return $this->superAdmin;
        }
    };
    $user->superAdmin = $superAdmin;
    $user->id = 1;

    Auth::guard('admin')->setUser($user);
}

test('the events page lists every traced change and can be searched by record id', function () {
    actAsTraceAdmin();

    Livewire::test(ListPendingChangeTraces::class)
        ->assertSuccessful()
        ->assertCountTableRecords(4)
        ->assertTableActionVisible('view', PendingChangeTrace::query()->where('model_id', $this->onceId)->first())
        ->searchTable($this->onceId)
        ->assertCountTableRecords(1);
});

test('the repeated page groups a record and hides one-off records by default', function () {
    actAsTraceAdmin();

    $page = Livewire::test(RepeatedPendingChanges::class)
        ->assertSuccessful()
        ->assertCountTableRecords(1);

    $row = $page->instance()->getTableRecords()->first();

    expect($row->model_id)->toBe($this->repeatedId)
        ->and((int) $row->times)->toBe(3)
        ->and((int) $row->distinct_changes)->toBe(2)
        ->and((int) $row->batches)->toBe(2)
        ->and((int) $row->devices)->toBe(2)
        ->and(explode(',', $row->outcomes))->toContain(
            PendingChangeTrace::OUTCOME_APPLIED,
            PendingChangeTrace::OUTCOME_ALREADY_DELETED,
            PendingChangeTrace::OUTCOME_DUPLICATE_TOMBSTONE,
        );

    $page->filterTable('repeated_only', false)->assertCountTableRecords(2);
});

test('the repeated page can be filtered by outcome and sorted by times', function () {
    actAsTraceAdmin();

    Livewire::test(RepeatedPendingChanges::class)
        ->filterTable('repeated_only', false)
        ->sortTable('times', 'desc')
        ->assertCountTableRecords(2)
        ->filterTable('outcome', PendingChangeTrace::OUTCOME_DUPLICATE_TOMBSTONE)
        ->assertCountTableRecords(1);
});

test('only super admins can open the trace pages', function () {
    actAsTraceAdmin(superAdmin: false);

    Livewire::test(ListPendingChangeTraces::class)->assertForbidden();
    Livewire::test(RepeatedPendingChanges::class)->assertForbidden();
});

/**
 * The slide-over's content as HTML (see the note where it is used).
 */
function renderTraceDetail(object $livewire, PendingChangeTrace $trace): string
{
    return \Filament\Schemas\Schema::make($livewire)
        ->record($trace)
        ->components(PendingChangeTraceResource::detailSchema())
        ->toHtml();
}

function makeStaleTrace(string $modelName, string $modelId, array $meta): PendingChangeTrace
{
    return PendingChangeTrace::create([
        'batch_id' => (string) Str::ulid(),
        'change_id' => (string) Str::ulid(),
        'model_name' => $modelName,
        'model_id' => $modelId,
        'operation' => 'updated',
        'outcome' => PendingChangeTrace::OUTCOME_STALE_IGNORED,
        'pos_device_id' => 'device-b',
        'meta' => $meta,
        'created_at' => now(),
    ]);
}

test('the stale page lists stale changes and compares the server row with what the device sent', function () {
    actAsTraceAdmin();

    $timezone = makeStaleTrace('Outlet', $this->onceId, [
        'currentUpdatedAt' => '2026-09-20 10:00:00',
        'incomingUpdatedAt' => '2026-09-20 02:00:00',
        'staleBySeconds' => 28800,
        'timezoneHint' => 'The gap is about 8h, a whole timezone offset: the device probably stamped updated_at in a different timezone.',
        'modelPosDeviceId' => 'device-a',
        'changedFields' => ['next_order_number' => ['current' => '12', 'incoming' => '11']],
        'existing' => ['name' => 'Main Outlet', 'next_order_number' => 12, 'updated_at' => '2026-09-20 10:00:00'],
        'received' => ['name' => 'Main Outlet', 'next_order_number' => 11, 'updated_at' => '2026-09-20 02:00:00'],
    ]);
    makeStaleTrace('Item', $this->repeatedId, ['staleBySeconds' => 45, 'changedFields' => ['name' => ['current' => 'A', 'incoming' => 'B']]]);

    $page = Livewire::test(StaleChanges::class)
        ->assertSuccessful()
        ->assertCountTableRecords(2)
        ->assertSee('Likely mismatch')
        ->assertSee('device-a')
        ->assertSee('next_order_number');

    // 8h and 45s: only the first is flagged
    $page->filterTable('timezone_suspected', true)->assertCountTableRecords(1);

    $stats = Livewire::test(StaleChanges::class)->instance()->stats();
    expect($stats)->toMatchArray(['stale' => 2, 'records' => 2, 'timezone' => 1]);

    // Compare opens without error...
    $compare = Livewire::test(StaleChanges::class)->mountTableAction('view', $timezone)->assertSuccessful();

    // ...and its content is the row as the server had it next to what the device
    // sent. (Action modals are not part of a Livewire test's HTML, so the schema
    // the modal shows is rendered directly.)
    $detail = renderTraceDetail($compare->instance(), $timezone);

    expect($detail)->toContain('Server row vs received')
        ->and($detail)->toContain('8h older than the server row')
        ->and($detail)->toContain('2 of 3 fields differ')
        ->and($detail)->toContain('timezone offset')
        ->and($detail)->toContain('next_order_number');
});

test('only stale changes appear on the stale page', function () {
    actAsTraceAdmin();

    // the seeded delete traces are not stale
    Livewire::test(StaleChanges::class)->assertCountTableRecords(0);
});

test('only super admins can open the stale page', function () {
    actAsTraceAdmin(superAdmin: false);

    Livewire::test(StaleChanges::class)->assertForbidden();
});

test('the events page slide-over also shows the comparison for a stale change', function () {
    actAsTraceAdmin();

    $trace = makeStaleTrace('Outlet', $this->onceId, [
        'existing' => ['name' => 'Main Outlet', 'updated_at' => '2026-09-20 10:00:00'],
        'received' => ['name' => 'Renamed', 'updated_at' => '2026-09-20 02:00:00'],
    ]);

    $events = Livewire::test(ListPendingChangeTraces::class)->mountTableAction('view', $trace)->assertSuccessful();

    $detail = renderTraceDetail($events->instance(), $trace);

    expect($detail)->toContain('Server row vs received')
        ->and($detail)->toContain('Renamed')
        ->and($detail)->toContain('Main Outlet')
        // the raw context box no longer repeats the row and payload
        ->and($detail)->not->toContain('&quot;existing&quot;')
        ->and($detail)->not->toContain('&quot;received&quot;');
});

test('a trace with no stored row or payload has no comparison section', function () {
    actAsTraceAdmin();

    $trace = makeStaleTrace('Outlet', $this->onceId, ['staleBySeconds' => 10]);

    $detail = renderTraceDetail(Livewire::test(ListPendingChangeTraces::class)->instance(), $trace);

    expect($detail)->not->toContain('Server row vs received')
        // the context box is one JSON block, not a list of loose values
        ->and($detail)->toContain('staleBySeconds');
});

/**
 * Follow a row action's link: parse the query string it builds and open the
 * events page with it, exactly as the browser would.
 */
function eventsPageFromLink(string $url): Testable
{
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    return Livewire::withQueryParams($query)->test(ListPendingChangeTraces::class);
}

test('the events page reads the search and filters from its URL', function () {
    actAsTraceAdmin();

    Livewire::withQueryParams(['search' => $this->onceId])
        ->test(ListPendingChangeTraces::class)
        ->assertCountTableRecords(1);

    // three deletes for the record, and no creates
    Livewire::withQueryParams(['search' => $this->repeatedId, 'filters' => ['operation' => ['value' => 'deleted']]])
        ->test(ListPendingChangeTraces::class)
        ->assertCountTableRecords(3);

    Livewire::withQueryParams(['search' => $this->repeatedId, 'filters' => ['operation' => ['value' => 'created']]])
        ->test(ListPendingChangeTraces::class)
        ->assertCountTableRecords(0);
});

test('the Events link on the repeated page opens exactly that record and operation', function () {
    actAsTraceAdmin();

    $page = Livewire::test(RepeatedPendingChanges::class);
    $row = $page->instance()->getTableRecords()->first();

    $url = $page->instance()->getTable()->getAction('events')->record($row)->getUrl();

    expect(urldecode($url))->toContain('search='.$this->repeatedId)->toContain('filters[operation][value]=deleted');

    // the same record has one more event, of a different operation, that must not show
    PendingChangeTrace::create([
        'batch_id' => (string) Str::ulid(), 'model_name' => 'PrintReceiptCache', 'model_id' => $this->repeatedId,
        'operation' => 'updated', 'outcome' => PendingChangeTrace::OUTCOME_APPLIED, 'created_at' => now(),
    ]);

    eventsPageFromLink($url)->assertCountTableRecords(3);
});

test('the Same record link on the events page and the stale page opens that record', function () {
    actAsTraceAdmin();

    $trace = PendingChangeTrace::query()->where('model_id', $this->onceId)->firstOrFail();

    $events = Livewire::test(ListPendingChangeTraces::class);
    $eventsUrl = $events->instance()->getTable()->getAction('sameRecord')->record($trace)->getUrl();

    expect(urldecode($eventsUrl))->toContain('search='.$this->onceId);
    eventsPageFromLink($eventsUrl)->assertCountTableRecords(1);

    $stale = makeStaleTrace('Outlet', $this->repeatedId, ['staleBySeconds' => 5]);
    $staleUrl = Livewire::test(StaleChanges::class)->instance()->getTable()->getAction('sameRecord')->record($stale)->getUrl();

    expect(urldecode($staleUrl))->toContain('search='.$this->repeatedId);
    eventsPageFromLink($staleUrl)->assertCountTableRecords(4);
});

test('the report lists the summary and every event oldest first with what a debugger needs', function () {
    $record = $this->repeatedId;
    $rows = [
        ['c-1', 'applied', 'tok-77560', 5, ['existing' => ['status' => 'pending', 'printed_attempts' => 0], 'received' => ['status' => 'pending', 'printed_attempts' => 1]]],
        ['c-2', 'applied', 'tok-77558', 4, ['existing' => ['status' => 'pending', 'printed_attempts' => 1], 'received' => ['status' => 'failed', 'printed_attempts' => 2]]],
        ['c-3', 'stale_ignored', 'tok-77561', 3, ['staleBySeconds' => 28800, 'timezoneHint' => 'The gap is about 8h, a whole timezone offset.']],
    ];

    foreach ($rows as [$changeId, $outcome, $token, $minutesAgo, $meta]) {
        PendingChangeTrace::create([
            'batch_id' => (string) Str::ulid(), 'change_id' => $changeId, 'model_name' => 'PrintReceiptCache', 'model_id' => $record,
            'operation' => 'updated', 'outcome' => $outcome, 'token_id' => $token, 'token_name' => 'auth-token', 'user_id' => '1609',
            'pos_device_id' => 'pos-device-1', 'ip_address' => '180.74.35.214', 'user_agent' => 'Dart/3.11 (dart:io)',
            'meta' => $meta, 'created_at' => now()->subMinutes($minutesAgo),
        ]);
    }

    $report = PendingChangeTraceReport::forGroup('PrintReceiptCache', $record, 'updated');

    expect($report)->toContain("Record:    PrintReceiptCache {$record}")
        ->toContain('Operation: updated')
        ->toContain('Reached the server 3 time(s): 3 distinct change id(s), 3 batch(es), 3 token(s), 1 POS device id(s)')
        ->toContain('applied x2')->toContain('stale_ignored x1')
        ->toContain('EVENTS (3, oldest first)')
        ->toContain('token: tok-77558 (auth-token)   user: 1609')
        ->toContain('ip: 180.74.35.214')
        ->toContain('user_agent: Dart/3.11 (dart:io)')
        // the fields that changed, and the stored row and payload
        ->toContain('- status: pending -> failed')
        ->toContain('- printed_attempts: 1 -> 2')
        ->toContain('server row before the change: {"status":"pending","printed_attempts":1}')
        ->toContain('received from the device: {"status":"failed","printed_attempts":2}')
        // stale detail
        ->toContain('updated_at was 8h older than the server row')
        ->toContain('timezone: The gap is about 8h');

    // a sequence reads in the order it happened
    expect(strpos($report, 'change_id: c-1'))->toBeLessThan(strpos($report, 'change_id: c-2'))
        ->and(strpos($report, 'change_id: c-2'))->toBeLessThan(strpos($report, 'change_id: c-3'));
});

test('a record with more events than the cap reports the newest ones', function () {
    $now = now();
    $rows = [];

    for ($i = 0; $i < PendingChangeTraceReport::MAX_EVENTS + 5; $i++) {
        $rows[] = [
            'id' => (string) Str::ulid(), 'batch_id' => (string) Str::ulid(), 'change_id' => sprintf('c-%03d', $i),
            'model_name' => 'PrintReceiptCache', 'model_id' => $this->repeatedId, 'operation' => 'updated',
            'outcome' => 'applied', 'created_at' => $now->copy()->subSeconds(1000 - $i),
        ];
    }

    PendingChangeTrace::query()->insert($rows);

    $report = PendingChangeTraceReport::forGroup('PrintReceiptCache', $this->repeatedId, 'updated');

    expect($report)->toContain('Reached the server 205 time(s)')
        ->toContain('EVENTS (newest 200 of 205, oldest first)')
        ->toContain('change_id: c-204')
        ->toContain('change_id: c-005')
        // the five oldest are the ones dropped
        ->not->toContain('change_id: c-004')
        ->not->toContain('change_id: c-000');
});

test('the report only covers the requested operation on the requested record', function () {
    makeStaleTrace('PrintReceiptCache', $this->repeatedId, ['staleBySeconds' => 5]);

    $report = PendingChangeTraceReport::forGroup('PrintReceiptCache', $this->repeatedId, 'deleted');

    // the three seeded deletes, not the extra "updated" stale trace
    expect($report)->toContain('Reached the server 3 time(s)')->not->toContain('stale_ignored');
});

test('an unknown record gives an empty but well-formed report', function () {
    $report = PendingChangeTraceReport::forGroup('PrintReceiptCache', 'nope', 'updated');

    expect($report)->toContain('Reached the server 0 time(s)')->toContain('Outcomes:  none')->toContain('EVENTS (0, oldest first)');
});

test('the Copy button on the repeated page sends the row report to the browser', function () {
    actAsTraceAdmin();

    $page = Livewire::test(RepeatedPendingChanges::class);
    $row = $page->instance()->getTableRecords()->first();

    $page->assertSeeHtml('copy-to-clipboard.window')
        ->assertTableActionExists('copy')
        ->callTableAction('copy', $row)
        ->assertDispatched('copy-to-clipboard', fn (string $event, array $params): bool => str_contains($params['text'], 'Record:    PrintReceiptCache '.$this->repeatedId)
            && str_contains($params['text'], 'Reached the server 3 time(s)'));
});

test('Delete all clears every trace from any of the trace pages', function (string $page) {
    actAsTraceAdmin();

    expect(PendingChangeTrace::query()->count())->toBeGreaterThan(0);

    Livewire::test($page)
        ->assertActionVisible('deleteAll')
        ->callAction('deleteAll')
        ->assertNotified('Sync change traces deleted')
        ->assertRedirect();

    expect(PendingChangeTrace::query()->count())->toBe(0);
})->with([
    'events' => ListPendingChangeTraces::class,
    'repeated' => RepeatedPendingChanges::class,
    'stale' => StaleChanges::class,
]);

test('the Delete all confirmation says how many traces will go', function () {
    actAsTraceAdmin();

    $action = Livewire::test(ListPendingChangeTraces::class)->instance()->getAction('deleteAll');

    expect($action->getModalDescription())->toContain(number_format(PendingChangeTrace::query()->count()).' trace(s)')
        ->and($action->isConfirmationRequired())->toBeTrue();
});

test('rows from the same second are ordered by processing order, newest first, and flip when sorted ascending', function () {
    actAsTraceAdmin();

    $second = now()->startOfSecond();
    $batch = (string) Str::ulid();
    $ids = [];

    // Five changes of one request, all in the same second, inserted in this order.
    foreach (['Sale', 'SaleItem', 'SaleItem', 'PrintReceiptCache', 'PredefinedOrder'] as $position => $model) {
        $ids[] = PendingChangeTrace::create([
            'batch_id' => $batch, 'change_id' => "ord-{$position}", 'model_name' => $model, 'model_id' => "order-{$position}",
            'operation' => 'created', 'outcome' => 'applied', 'created_at' => $second,
        ])->id;
    }

    $newestFirst = Livewire::withQueryParams(['search' => $batch])->test(ListPendingChangeTraces::class);
    $newestFirst->assertCanSeeTableRecords(PendingChangeTrace::query()->whereIn('id', array_reverse($ids))->orderByRaw('id desc')->get(), inOrder: true);

    Livewire::withQueryParams(['search' => $batch])->test(ListPendingChangeTraces::class)
        ->sortTable('created_at', 'asc')
        ->assertCanSeeTableRecords(PendingChangeTrace::query()->whereIn('id', $ids)->orderBy('id')->get(), inOrder: true);
});

test('the Same batch link opens every change of that sync request', function () {
    actAsTraceAdmin();

    $other = PendingChangeTrace::query()->where('model_id', $this->onceId)->firstOrFail();
    $batchRows = PendingChangeTrace::query()->where('batch_id', $other->batch_id)->count();

    $events = Livewire::test(ListPendingChangeTraces::class);
    $url = $events->instance()->getTable()->getAction('sameBatch')->record($other)->getUrl();

    expect(urldecode($url))->toContain('search='.$other->batch_id);
    eventsPageFromLink($url)->assertCountTableRecords($batchRows);
});

test('the Same Token ID button opens exactly that token\'s changes', function () {
    actAsTraceAdmin();

    // seeded: token 11 sent two changes for the repeated record, token 12 sent one, one has no token
    $withToken = PendingChangeTrace::query()->where('token_id', '11')->firstOrFail();

    $events = Livewire::test(ListPendingChangeTraces::class);
    $action = $events->instance()->getTable()->getAction('sameToken');
    $url = $action->record($withToken)->getUrl();

    expect(urldecode($url))->toContain('filters[token_id][token_id]=11');
    eventsPageFromLink($url)->assertCountTableRecords(2);

    // no token on the row: nothing to follow, so the button is hidden
    $withoutToken = PendingChangeTrace::query()->where('model_id', $this->onceId)->firstOrFail();
    $events->assertTableActionHidden('sameToken', $withoutToken)
        ->assertTableActionVisible('sameToken', $withToken);
});

test('the token filter matches the whole token id, not a piece of it', function () {
    actAsTraceAdmin();

    PendingChangeTrace::create([
        'batch_id' => (string) Str::ulid(), 'change_id' => 'tok-110', 'model_name' => 'PrintReceiptCache', 'model_id' => $this->onceId,
        'operation' => 'updated', 'outcome' => 'applied', 'token_id' => '110', 'created_at' => now(),
    ]);

    // "11" must not also pull in token "110"
    Livewire::withQueryParams(['filters' => ['token_id' => ['token_id' => '11']]])
        ->test(ListPendingChangeTraces::class)
        ->assertCountTableRecords(2);
});

test('the Time column shows milliseconds', function () {
    actAsTraceAdmin();

    DB::table('pending_change_traces')->where('model_id', $this->onceId)->update(['created_at' => '2026-09-20 05:09:04.123']);

    Livewire::withQueryParams(['search' => $this->onceId])
        ->test(ListPendingChangeTraces::class)
        ->assertSee(':04.123');
});

test('rows within the same second are told apart by milliseconds', function () {
    actAsTraceAdmin();

    $ids = [];
    foreach (['2026-09-20 05:09:04.900', '2026-09-20 05:09:04.100', '2026-09-20 05:09:04.500'] as $i => $time) {
        DB::table('pending_change_traces')->insert([
            'id' => (string) Str::ulid(), 'batch_id' => 'ms-batch', 'change_id' => "ms-{$i}", 'model_name' => 'Outlet',
            'model_id' => "ms-record-{$i}", 'operation' => 'updated', 'outcome' => 'applied', 'created_at' => $time,
        ]);
    }

    $order = Livewire::withQueryParams(['search' => 'ms-batch'])->test(ListPendingChangeTraces::class)
        ->instance()->getTableRecords()->pluck('change_id')->all();

    // newest first: .900, .500, .100 (inserted as .900, .100, .500)
    expect($order)->toBe(['ms-0', 'ms-2', 'ms-1']);
});

test('the report shows milliseconds', function () {
    DB::table('pending_change_traces')->where('model_id', $this->onceId)->update(['created_at' => '2026-09-20 05:09:04.123']);

    $report = PendingChangeTraceReport::forGroup('PrintReceiptCache', $this->onceId, 'deleted');

    expect($report)->toContain('2026-09-20 05:09:04.123');
});

test('pruning removes traces older than the two-day retention and keeps newer ones', function () {
    $old = PendingChangeTrace::create([
        'batch_id' => (string) Str::ulid(), 'model_name' => 'Outlet', 'model_id' => 'prune-old', 'operation' => 'updated',
        'outcome' => 'applied', 'created_at' => now()->subDays(3),
    ]);
    $recent = PendingChangeTrace::create([
        'batch_id' => (string) Str::ulid(), 'model_name' => 'Outlet', 'model_id' => 'prune-recent', 'operation' => 'updated',
        'outcome' => 'applied', 'created_at' => now()->subDay(),
    ]);

    // a dry run changes nothing
    Artisan::call('pending-change-traces:prune', ['--dry-run' => true]);
    expect(PendingChangeTrace::query()->whereKey($old->id)->exists())->toBeTrue();

    Artisan::call('pending-change-traces:prune');

    expect(PendingChangeTrace::query()->whereKey($old->id)->exists())->toBeFalse()
        ->and(PendingChangeTrace::query()->whereKey($recent->id)->exists())->toBeTrue();
});

test('the millisecond migration runs and reverses cleanly, and keeps existing rows', function () {
    $migration = require database_path('migrations/2026_09_20_000003_add_millisecond_precision_to_pending_change_traces.php');

    $migration->up();
    expect(DB::table('pending_change_traces')->where('model_id', $this->onceId)->exists())->toBeTrue();

    $migration->down();
    expect(DB::table('pending_change_traces')->where('model_id', $this->onceId)->exists())->toBeTrue();
});

test('the comparison says nothing differs when a device re-sent data the server already had', function () {
    actAsTraceAdmin();

    $replay = makeStaleTrace('SaleItem', $this->onceId, [
        'staleBySeconds' => 0,
        'existing' => ['updated_at' => '2026-09-20 05:19:23', 'created_at' => '2026-09-20 05:19:18', 'quantity' => '1.00'],
        'received' => ['updated_at' => '2026-09-20 05:19:23.000', 'created_at' => '2026-09-20 05:19:18.000', 'quantity' => 1],
    ]);

    $detail = renderTraceDetail(Livewire::test(ListPendingChangeTraces::class)->instance(), $replay);

    expect($detail)->toContain('Nothing differs')
        ->toContain('0 of 3 fields differ')
        ->toContain('the same age as the server row')
        ->not->toContain('0s older');
});

test('the nothing-differs notice is not shown when something really differs', function () {
    actAsTraceAdmin();

    $changed = makeStaleTrace('SaleItem', $this->onceId, [
        'existing' => ['updated_at' => '2026-09-20 05:19:23', 'quantity' => '1.00'],
        'received' => ['updated_at' => '2026-09-20 05:19:23.000', 'quantity' => 2],
    ]);

    $detail = renderTraceDetail(Livewire::test(ListPendingChangeTraces::class)->instance(), $changed);

    expect($detail)->not->toContain('Nothing differs')->toContain('1 of 2 fields differ');
});

test('a single trace report has everything shown in the View slide-over', function () {
    $trace = makeStaleTrace('Outlet', $this->onceId, [
        'currentUpdatedAt' => '2026-09-20 10:00:00',
        'staleBySeconds' => 28800,
        'timezoneHint' => 'The gap is about 8h, a whole timezone offset.',
        'existing' => ['name' => 'Main Outlet', 'updated_at' => '2026-09-20 10:00:00'],
        'received' => ['name' => 'Renamed', 'updated_at' => '2026-09-20 02:00:00'],
    ]);
    $trace->update(['detail' => 'Ignored: older than the server row', 'token_id' => '77', 'token_name' => 'auth-token', 'user_id' => '1609', 'ip_address' => '10.0.0.5']);

    $report = PendingChangeTraceReport::forEvent($trace->fresh());

    expect($report)->toStartWith('SYNC CHANGE TRACE')
        ->toContain("Record:    Outlet {$this->onceId}")
        ->toContain('Operation: updated')
        ->toContain('Stale (ignored, touched) (stale_ignored)')
        ->toContain('batch_id: '.$trace->batch_id)
        ->toContain('token: 77 (auth-token)   user: 1609')
        ->toContain('ip: 10.0.0.5')
        ->toContain('detail: Ignored: older than the server row')
        ->toContain('updated_at was 8h older than the server row')
        ->toContain('- name: Main Outlet -> Renamed')
        ->toContain('server row before the change: {"name":"Main Outlet"')
        ->toContain('received from the device: {"name":"Renamed"')
        // one event: no "#1" numbering, no summary counts
        ->not->toContain('#1')
        ->not->toContain('Reached the server');
});

test('the View slide-over has a Copy details button that copies the trace report', function (string $page) {
    actAsTraceAdmin();

    $trace = makeStaleTrace('Outlet', $this->onceId, ['existing' => ['name' => 'Main Outlet'], 'received' => ['name' => 'Renamed']]);

    $livewire = Livewire::test($page)->mountTableAction('view', $trace)->assertSuccessful();

    $footer = $livewire->instance()->getMountedAction()->getModalFooterActions();

    expect(array_keys($footer))->toContain('copyDetails');

    $handler = $footer['copyDetails']->getAlpineClickHandler();

    // copies in the browser, with the report embedded and a fallback when the clipboard API is blocked
    expect($handler)->toContain('navigator.clipboard.writeText')
        ->toContain('execCommand')
        ->toContain('SYNC CHANGE TRACE')
        ->toContain($trace->batch_id)
        ->toContain('Renamed');
})->with([
    'events' => ListPendingChangeTraces::class,
    'stale' => StaleChanges::class,
]);

test('the Copy details handler is a valid JavaScript expression', function () {
    $trace = makeStaleTrace('Outlet', $this->onceId, ['received' => ['name' => "O'Brien \"quoted\" \ back\nline"]]);

    $handler = PendingChangeTraceResource::copyDetailsFooterActions($trace)[0]->getAlpineClickHandler();

    // the report is embedded as one JSON string literal, so quotes, backslashes
    // and newlines in the payload cannot break out of it
    preg_match('/const text = (.+)\n/', $handler, $match);

    expect(json_decode($match[1]))->toBeString()->toContain("O'Brien")->toContain('SYNC CHANGE TRACE');
});
