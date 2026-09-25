<?php

use App\Http\Requests\v1\PendingChangeSyncRequest;
use App\Models\PendingChangeTrace;
use App\Models\PrintReceiptCache;
use App\Services\PendingChangesService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/*
 * These drive the real PendingChangesService through PrintReceiptCache. On the
 * project's normal (pre-migrated Postgres) test database the tables already
 * exist and only the rows created here are removed afterwards. On a bare
 * SQLite database the few tables involved are created and dropped around each
 * test.
 */

beforeEach(function () {
    $this->createdTables = [];

    if (! Schema::hasTable('print_receipt_cache')) {
        Schema::create('print_receipt_cache', function ($table) {
            $table->string('id')->primary();
            $table->string('sale_id')->nullable();
            $table->string('outlet_id')->nullable();
            $table->string('shift_id')->nullable();
            $table->string('print_type')->nullable();
            $table->integer('order_number')->nullable();
            $table->string('table_number')->nullable();
            $table->string('paper_width')->nullable();
            $table->json('print_data')->nullable();
            $table->string('department_printer_id')->nullable();
            $table->string('printer_setting_id')->nullable();
            $table->string('status')->nullable();
            $table->integer('printed_attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->string('pos_device_id')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        $this->createdTables[] = 'print_receipt_cache';
    }

    if (! Schema::hasTable('deleted_models')) {
        (require database_path('migrations/2025_11_11_022842_create_deleted_models_table.php'))->up();
        $this->createdTables[] = 'deleted_models';
    }

    if (! Schema::hasTable('pending_change_traces')) {
        (require database_path('migrations/2026_09_20_000000_create_pending_change_traces_table.php'))->up();
        $this->createdTables[] = 'pending_change_traces';
    }

    $this->recordId = (string) Str::ulid();
    $this->otherId = (string) Str::ulid();
    config(['data-sync.change_trace.enabled' => true]);
});

afterEach(function () {
    foreach ($this->createdTables as $table) {
        Schema::dropIfExists($table);
    }

    // Pre-existing (Postgres) tables: remove only what these tests wrote.
    $ids = [$this->recordId, $this->otherId];

    if (! in_array('print_receipt_cache', $this->createdTables, true)) {
        DB::table('print_receipt_cache')->whereIn('id', $ids)->delete();
    }

    if (! in_array('deleted_models', $this->createdTables, true)) {
        DB::table('deleted_models')->where('model', PrintReceiptCache::class)->whereIn('key', $ids)->delete();
    }

    if (! in_array('pending_change_traces', $this->createdTables, true)) {
        DB::table('pending_change_traces')->whereIn('model_id', $ids)->delete();
    }
});

function pendingChange(string $operation, string $modelId, array $data = [], ?string $changeId = null): array
{
    return [
        'id' => $changeId ?? (string) Str::ulid(),
        'model_name' => 'PrintReceiptCache',
        'model_id' => $modelId,
        'operation' => $operation,
        'data' => json_encode($data),
    ];
}

function syncPendingBatch(array $changes, ?PendingChangesService $service = null): array
{
    $request = PendingChangeSyncRequest::create('/api/v1/pending-changes', 'POST', ['changes' => $changes]);
    $request->setContainer(app())->setRedirector(app('redirect'));
    $request->validateResolved();

    return ($service ?? new PendingChangesService)->processPendingChanges($request)->getData(true);
}

function traceOutcomesFor(string $modelId, string $operation): array
{
    return PendingChangeTrace::query()
        ->where('model_id', $modelId)
        ->where('operation', $operation)
        ->orderBy('id')
        ->pluck('outcome')
        ->all();
}

test('a replayed delete, a resurrected row and the next delete are each traced with their own outcome', function () {
    $id = $this->recordId;
    $row = ['id' => $id, 'print_type' => 'kitchen', 'updated_at' => '2026-09-20 10:00:00'];

    syncPendingBatch([pendingChange('created', $id, $row)]);
    syncPendingBatch([pendingChange('deleted', $id)]);
    // The device re-sends the delete: the row is already gone.
    syncPendingBatch([pendingChange('deleted', $id)]);
    // ...and replays an old create, which brings the row back.
    syncPendingBatch([pendingChange('created', $id, $row)]);
    // Deleting the resurrected row collides with the first tombstone.
    $last = syncPendingBatch([pendingChange('deleted', $id), pendingChange('created', $this->otherId, ['id' => $this->otherId])]);

    expect(traceOutcomesFor($id, 'created'))->toBe([
        PendingChangeTrace::OUTCOME_APPLIED,
        PendingChangeTrace::OUTCOME_RECREATED_AFTER_DELETE,
    ])->and(traceOutcomesFor($id, 'deleted'))->toBe([
        PendingChangeTrace::OUTCOME_APPLIED,
        PendingChangeTrace::OUTCOME_ALREADY_DELETED,
        PendingChangeTrace::OUTCOME_DUPLICATE_TOMBSTONE,
    ]);

    // The delete is accepted: the resurrected row is gone (not left for the device
    // to re-send forever) and the one existing tombstone is reused, not duplicated.
    expect(PrintReceiptCache::withoutGlobalScopes()->whereKey($id)->exists())->toBeFalse()
        ->and(DB::table('deleted_models')->where('model', PrintReceiptCache::class)->where('key', $id)->count())->toBe(1);

    // The duplicate tombstone must not stop later changes in the same batch.
    expect($last['data']['errors'])->toBe([])
        ->and(traceOutcomesFor($this->otherId, 'created'))->toBe([PendingChangeTrace::OUTCOME_APPLIED]);

    $deletedDetail = PendingChangeTrace::query()->where('model_id', $id)->where('outcome', PendingChangeTrace::OUTCOME_ALREADY_DELETED)->value('detail');
    expect($deletedDetail)->toContain('tombstone was written at');
});

test('every trace row in one request shares a batch id and carries the client change id', function () {
    $changeId = (string) Str::ulid();

    syncPendingBatch([
        pendingChange('created', $this->recordId, ['id' => $this->recordId], $changeId),
        pendingChange('created', $this->otherId, ['id' => $this->otherId]),
    ]);

    $traces = PendingChangeTrace::query()->whereIn('model_id', [$this->recordId, $this->otherId])->get();

    expect($traces)->toHaveCount(2)
        ->and($traces->pluck('batch_id')->unique())->toHaveCount(1)
        ->and($traces->firstWhere('model_id', $this->recordId)->change_id)->toBe($changeId);
});

test('a stale update is traced and logged with who sent it and which fields differ', function () {
    Log::spy();

    $id = $this->recordId;
    $newer = now()->subMinutes(1)->format('Y-m-d H:i:s');
    $older = now()->subMinutes(10)->format('Y-m-d H:i:s');

    syncPendingBatch([pendingChange('created', $id, ['id' => $id, 'status' => 'printed', 'pos_device_id' => 'device-a', 'updated_at' => $newer])]);

    // A second device still holding the older state pushes its own update.
    syncPendingBatch([pendingChange('updated', $id, ['status' => 'pending', 'pos_device_id' => 'device-b', 'updated_at' => $older])]);

    $trace = PendingChangeTrace::query()->where('model_id', $id)->where('operation', 'updated')->firstOrFail();

    expect($trace->outcome)->toBe(PendingChangeTrace::OUTCOME_STALE_IGNORED)
        ->and($trace->pos_device_id)->toBe('device-b')
        ->and($trace->meta['modelPosDeviceId'])->toBe('device-a')
        ->and($trace->meta['incomingPosDeviceId'])->toBe('device-b')
        ->and($trace->meta['staleBySeconds'])->toBeGreaterThan(0)
        ->and($trace->meta['changedFields']['status'])->toBe(['current' => 'printed', 'incoming' => 'pending'])
        // nine minutes apart is a genuine concurrent edit, not a timezone offset
        ->and($trace->meta)->not->toHaveKey('timezoneHint');

    Log::shouldHaveReceived('info')->withArgs(fn ($message, $context = []) => str_contains($message, 'Ignoring stale pending change')
        && $context['modelId'] === $id
        && isset($context['changeId'], $context['batchId'])
        && $context['changedFields']['status']['incoming'] === 'pending')->once();
});

test('an update for a row that does not exist is traced as not found', function () {
    syncPendingBatch([pendingChange('updated', $this->recordId, ['status' => 'printed'])]);

    expect(traceOutcomesFor($this->recordId, 'updated'))->toBe([PendingChangeTrace::OUTCOME_NOT_FOUND]);
});

test('a change that throws is traced as an error and does not stop the rest of the batch', function () {
    $service = new class extends PendingChangesService
    {
        protected function handleUpdate($modelClass, $modelId, $data)
        {
            throw new RuntimeException('boom');
        }
    };

    $result = syncPendingBatch([
        pendingChange('updated', $this->recordId, ['status' => 'printed']),
        pendingChange('created', $this->otherId, ['id' => $this->otherId]),
    ], $service);

    expect(traceOutcomesFor($this->recordId, 'updated'))->toBe([PendingChangeTrace::OUTCOME_ERROR])
        ->and(PendingChangeTrace::query()->where('model_id', $this->recordId)->value('detail'))->toBe('boom')
        ->and(traceOutcomesFor($this->otherId, 'created'))->toBe([PendingChangeTrace::OUTCOME_APPLIED])
        ->and($result['data']['errors'])->toHaveCount(1);
});

test('a change for a model that is not syncable is traced as rejected', function () {
    $change = pendingChange('created', 'x', []);
    $change['model_name'] = 'User';

    syncPendingBatch([$change]);

    $trace = PendingChangeTrace::query()->where('model_name', 'User')->where('model_id', 'x')->firstOrFail();
    $trace->delete();

    expect($trace->outcome)->toBe(PendingChangeTrace::OUTCOME_REJECTED);
});

test('nothing is recorded when tracing is disabled', function () {
    config(['data-sync.change_trace.enabled' => false]);

    syncPendingBatch([pendingChange('created', $this->recordId, ['id' => $this->recordId])]);

    expect(PendingChangeTrace::query()->where('model_id', $this->recordId)->count())->toBe(0)
        ->and(PrintReceiptCache::withoutGlobalScopes()->whereKey($this->recordId)->exists())->toBeTrue();
});

test('a stale gap of a whole timezone offset is flagged as a likely timezone mismatch', function () {
    $id = $this->recordId;

    // The server row was written "now" in the server's timezone; the device
    // stamped its change eight hours behind that (UTC vs Asia/Kuala_Lumpur).
    $current = now()->subMinutes(1)->format('Y-m-d H:i:s');
    $incoming = now()->subHours(8)->subMinutes(1)->format('Y-m-d H:i:s');

    syncPendingBatch([pendingChange('created', $id, ['id' => $id, 'status' => 'printed', 'updated_at' => $current])]);
    syncPendingBatch([pendingChange('updated', $id, ['status' => 'pending', 'updated_at' => $incoming])]);

    $trace = PendingChangeTrace::query()->where('model_id', $id)->where('operation', 'updated')->firstOrFail();

    expect($trace->outcome)->toBe(PendingChangeTrace::OUTCOME_STALE_IGNORED)
        ->and($trace->meta['staleBySeconds'])->toBeBetween(28700, 28900)
        ->and($trace->meta['timezoneHint'])->toContain('8h')->toContain('timezone');
});

test('a stale change keeps the server row as it was and everything the device sent', function () {
    $id = $this->recordId;
    $newer = now()->subMinutes(1)->format('Y-m-d H:i:s');
    $older = now()->subMinutes(10)->format('Y-m-d H:i:s');

    syncPendingBatch([pendingChange('created', $id, ['id' => $id, 'status' => 'printed', 'printed_attempts' => 2, 'updated_at' => $newer])]);
    syncPendingBatch([pendingChange('updated', $id, ['status' => 'pending', 'printed_attempts' => 1, 'updated_at' => $older, 'not_a_column' => 'kept-in-received'])]);

    $meta = PendingChangeTrace::query()->where('model_id', $id)->where('operation', 'updated')->firstOrFail()->meta;

    // The row exactly as the server had it (before the touch bumped updated_at).
    expect($meta['existing']['status'])->toBe('printed')
        ->and((int) $meta['existing']['printed_attempts'])->toBe(2)
        ->and($meta['existing']['updated_at'])->toContain($newer)
        // The device's payload as sent, including fields the server ignores.
        ->and($meta['received']['status'])->toBe('pending')
        ->and($meta['received']['updated_at'])->toBe($older)
        ->and($meta['received']['not_a_column'])->toBe('kept-in-received');
});

test('the payload is kept for changes that were not applied, but not for plain applies', function () {
    // PrintReceiptCache is a payload model by default (see the tests below);
    // opt out to see the plain behaviour.
    config(['data-sync.change_trace.payload_models' => []]);

    syncPendingBatch([pendingChange('created', $this->otherId, ['id' => $this->otherId, 'status' => 'printed'])]);
    syncPendingBatch([pendingChange('updated', $this->recordId, ['status' => 'printed'])]);

    $applied = PendingChangeTrace::query()->where('model_id', $this->otherId)->firstOrFail();
    $notFound = PendingChangeTrace::query()->where('model_id', $this->recordId)->firstOrFail();

    expect($applied->outcome)->toBe(PendingChangeTrace::OUTCOME_APPLIED)
        ->and($applied->meta)->not->toHaveKey('received')
        ->and($notFound->outcome)->toBe(PendingChangeTrace::OUTCOME_NOT_FOUND)
        ->and($notFound->meta['received'])->toBe(['status' => 'printed']);
});

test('credentials in a stored snapshot are masked and long values are cut', function () {
    $service = new PendingChangesService;

    $snapshot = (new ReflectionMethod($service, 'snapshot'))->invoke($service, [
        'name' => 'Main',
        'password' => 'hunter2',
        'staff_pin' => '1234',
        'pin' => '9999',
        'api_token' => 'abc',
        'spinner' => 'not-a-pin',
        'notes' => str_repeat('x', 1000),
        'nested' => ['a' => 1],
    ]);

    expect($snapshot['name'])->toBe('Main')
        ->and($snapshot['password'])->toBe('••••••••')
        ->and($snapshot['staff_pin'])->toBe('••••••••')
        ->and($snapshot['pin'])->toBe('••••••••')
        ->and($snapshot['api_token'])->toBe('••••••••')
        ->and($snapshot['spinner'])->toBe('not-a-pin')
        ->and(mb_strlen($snapshot['notes']))->toBeLessThanOrEqual(1003)
        ->and($snapshot['nested'])->toBe('{"a":1}');
});

test('applied updates to a payload model keep what was sent and the row as it was, so a sequence can be replayed', function () {
    $id = $this->recordId;
    $t1 = now()->subMinutes(5)->format('Y-m-d H:i:s');
    $t2 = now()->subMinutes(4)->format('Y-m-d H:i:s');
    $t3 = now()->subMinutes(3)->format('Y-m-d H:i:s');

    syncPendingBatch([pendingChange('created', $id, ['id' => $id, 'status' => 'pending', 'printed_attempts' => 0, 'print_data' => ['big' => 'blob'], 'updated_at' => $t1])]);
    syncPendingBatch([pendingChange('updated', $id, ['status' => 'pending', 'printed_attempts' => 1, 'updated_at' => $t2])]);
    syncPendingBatch([pendingChange('updated', $id, ['status' => 'failed', 'printed_attempts' => 2, 'updated_at' => $t3])]);

    $updates = PendingChangeTrace::query()->where('model_id', $id)->where('operation', 'updated')->orderBy('id')->get();

    expect($updates->pluck('outcome')->all())->toBe([PendingChangeTrace::OUTCOME_APPLIED, PendingChangeTrace::OUTCOME_APPLIED]);

    // 1st update: attempts 0 -> 1
    expect((int) $updates[0]->meta['existing']['printed_attempts'])->toBe(0)
        ->and((int) $updates[0]->meta['received']['printed_attempts'])->toBe(1)
        // 2nd update: pending -> failed, attempts 1 -> 2
        ->and($updates[1]->meta['existing']['status'])->toBe('pending')
        ->and($updates[1]->meta['received']['status'])->toBe('failed')
        ->and((int) $updates[1]->meta['existing']['printed_attempts'])->toBe(1)
        ->and((int) $updates[1]->meta['received']['printed_attempts'])->toBe(2);

    // and the comparison view has the changed fields highlighted
    $changed = collect($updates[1]->comparisonRows())->where('differs', true)->pluck('field')->all();
    expect($changed)->toContain('status')->toContain('printed_attempts')->toContain('updated_at');
});

test('large fields are left out of stored snapshots', function () {
    $id = $this->recordId;

    syncPendingBatch([pendingChange('created', $id, ['id' => $id, 'status' => 'pending', 'print_data' => ['big' => str_repeat('x', 5000)]])]);
    syncPendingBatch([pendingChange('updated', $id, ['status' => 'failed', 'print_data' => ['big' => str_repeat('y', 5000)]])]);

    $meta = PendingChangeTrace::query()->where('model_id', $id)->where('operation', 'updated')->firstOrFail()->meta;

    expect($meta['existing']['print_data'])->toBe('(omitted)')
        ->and($meta['received']['print_data'])->toBe('(omitted)')
        ->and($meta['received']['status'])->toBe('failed');
});

test('a payload model keeps the sent data on create and the row on delete', function () {
    $id = $this->recordId;

    syncPendingBatch([pendingChange('created', $id, ['id' => $id, 'status' => 'pending'])]);
    syncPendingBatch([pendingChange('deleted', $id)]);

    $create = PendingChangeTrace::query()->where('model_id', $id)->where('operation', 'created')->firstOrFail()->meta;
    $delete = PendingChangeTrace::query()->where('model_id', $id)->where('operation', 'deleted')->firstOrFail()->meta;

    // a create has nothing before it
    expect($create['received']['status'])->toBe('pending')
        ->and($create)->not->toHaveKey('existing')
        // a delete shows the state the ticket was in when it went
        ->and($delete['existing']['status'])->toBe('pending');
});

test('models that are not payload models keep nothing for applied changes', function () {
    config(['data-sync.change_trace.payload_models' => []]);

    $id = $this->recordId;

    syncPendingBatch([pendingChange('created', $id, ['id' => $id, 'status' => 'pending'])]);
    syncPendingBatch([pendingChange('updated', $id, ['status' => 'failed'])]);

    $meta = PendingChangeTrace::query()->where('model_id', $id)->where('operation', 'updated')->firstOrFail()->meta;

    expect($meta ?? [])->not->toHaveKey('existing')->not->toHaveKey('received');
});

test('with tracing disabled a payload model records nothing at all', function () {
    config(['data-sync.change_trace.enabled' => false]);

    syncPendingBatch([pendingChange('created', $this->recordId, ['id' => $this->recordId, 'status' => 'pending'])]);

    expect(PendingChangeTrace::query()->where('model_id', $this->recordId)->count())->toBe(0);
});

test('by default every change keeps the payload the device sent, whatever its outcome', function () {
    $id = $this->recordId;

    // applied
    syncPendingBatch([pendingChange('created', $id, ['id' => $id, 'status' => 'pending', 'printed_attempts' => 0])]);
    // not found
    syncPendingBatch([pendingChange('updated', $this->otherId, ['status' => 'printed'])]);
    // rejected: a model the device may not sync
    $rejected = pendingChange('created', 'user-1', ['email' => 'x@example.com']);
    $rejected['model_name'] = 'User';
    syncPendingBatch([$rejected]);

    $applied = PendingChangeTrace::query()->where('model_id', $id)->firstOrFail();
    $notFound = PendingChangeTrace::query()->where('model_id', $this->otherId)->firstOrFail();
    $refused = PendingChangeTrace::query()->where('model_id', 'user-1')->firstOrFail();

    expect($applied->outcome)->toBe(PendingChangeTrace::OUTCOME_APPLIED)
        ->and($applied->meta['received']['status'])->toBe('pending')
        ->and($notFound->outcome)->toBe(PendingChangeTrace::OUTCOME_NOT_FOUND)
        ->and($notFound->meta['received'])->toBe(['status' => 'printed'])
        ->and($refused->outcome)->toBe(PendingChangeTrace::OUTCOME_REJECTED)
        ->and($refused->meta['received'])->toBe(['email' => 'x@example.com']);

    PendingChangeTrace::query()->where('model_id', 'user-1')->delete();
});

test('every model is covered by default, and a narrower list stops keeping applied payloads for the rest', function () {
    $service = new PendingChangesService;
    $keeps = fn (string $class): bool => (new ReflectionMethod($service, 'keepsAppliedPayload'))->invoke($service, $class);

    expect(config('data-sync.change_trace.payload_models'))->toBe(['*'])
        ->and($keeps('App\\Models\\Sale'))->toBeTrue()
        ->and($keeps('App\\Models\\Anything'))->toBeTrue();

    config(['data-sync.change_trace.payload_models' => ['App\\Models\\Sale']]);

    expect($keeps('App\\Models\\Sale'))->toBeTrue()
        ->and($keeps('App\\Models\\PrintReceiptCache'))->toBeFalse();
});

test('long values are kept up to 1000 characters for later reference', function () {
    $service = new PendingChangesService;

    $snapshot = (new ReflectionMethod($service, 'snapshot'))->invoke($service, [
        'modifier_json' => str_repeat('m', 900),
        'notes' => str_repeat('n', 5000),
    ]);

    expect($snapshot['modifier_json'])->toBe(str_repeat('m', 900))
        ->and(mb_strlen($snapshot['notes']))->toBeLessThanOrEqual(1003);
});

test('traces are kept for two days by default', function () {
    expect(config('data-sync.change_trace.retention_days'))->toBe(2);
});

test('the recorder writes millisecond timestamps', function () {
    syncPendingBatch([pendingChange('created', $this->recordId, ['id' => $this->recordId])]);

    $raw = DB::table('pending_change_traces')->where('model_id', $this->recordId)->value('created_at');

    expect($raw)->toMatch('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\.\d{3}$/');
});
