<?php

use App\Services\PendingChangesService;
use Illuminate\Database\Eloquent\Model;

function callProtectedMethod(object $object, string $method, array $args = []): mixed
{
    $reflection = new ReflectionMethod($object, $method);
    $reflection->setAccessible(true);

    return $reflection->invokeArgs($object, $args);
}

function makeTimestampedModel(string $updatedAt): Model
{
    $model = new class extends Model
    {
        protected $fillable = ['updated_at'];
    };

    $model->exists = true;
    $model->setRawAttributes(['updated_at' => $updatedAt], true);

    return $model;
}

test('the syncable-models allowlist rejects models deliberately excluded from device sync', function () {
    $service = new PendingChangesService;

    // Each excluded for a concrete reason found in its own $fillable -- see
    // config/data-sync.php's syncable_models docblock.
    $excluded = [
        'App\\Models\\User',
        'App\\Models\\AccessControl',
        'App\\Models\\AppVersion',
        'App\\Models\\Feature',
        'App\\Models\\CompanyFeature',
    ];

    foreach ($excluded as $modelClass) {
        expect(callProtectedMethod($service, 'isSyncableModel', [$modelClass]))
            ->toBeFalse("{$modelClass} should not be syncable from a POS device");
    }
});

test('the syncable-models allowlist allows models known to be legitimately synced', function () {
    $service = new PendingChangesService;

    $allowed = [
        'App\\Models\\Item',
        'App\\Models\\Staff',
        'App\\Models\\ItemTax',
        'App\\Models\\Receipt',
        // is_active toggling has real, expected side effects
        // (PosDeviceObserver::updated()) and isn't a security gate.
        'App\\Models\\PosDevice',
        // Plain audit/activity logs the client writes automatically during
        // normal shift/print/void flows (isInsertToPending: true in the
        // mobile app) -- found missing from the allowlist via live retest
        // (CashDrawerLog got stuck retrying forever after a shift close).
        'App\\Models\\CashDrawerLog',
        'App\\Models\\ErrorLog',
        'App\\Models\\PrintingLog',
        'App\\Models\\DeletedSaleItem',
    ];

    foreach ($allowed as $modelClass) {
        expect(callProtectedMethod($service, 'isSyncableModel', [$modelClass]))
            ->toBeTrue("{$modelClass} should be syncable from a POS device");
    }
});

test('the syncable-models allowlist rejects an arbitrary fully-qualified class outside App\\Models', function () {
    $service = new PendingChangesService;

    expect(callProtectedMethod($service, 'isSyncableModel', ['Illuminate\\Foundation\\Application']))
        ->toBeFalse();
});

test('isStaleChange flags a genuinely older incoming change as stale', function () {
    $service = new PendingChangesService;
    $model = makeTimestampedModel('2026-01-01 12:00:00');

    $isStale = callProtectedMethod($service, 'isStaleChange', [
        $model, ['updated_at' => '2026-01-01 11:00:00'],
    ]);

    expect($isStale)->toBeTrue();
});

test('isStaleChange does not flag a genuinely newer incoming change', function () {
    $service = new PendingChangesService;
    $model = makeTimestampedModel('2026-01-01 12:00:00');

    $isStale = callProtectedMethod($service, 'isStaleChange', [
        $model, ['updated_at' => '2026-01-01 13:00:00'],
    ]);

    expect($isStale)->toBeFalse();
});

test('isStaleChange fails open when the incoming timestamp is implausibly far in the future', function () {
    $service = new PendingChangesService;
    // A record genuinely updated a minute ago on the server...
    $model = makeTimestampedModel(now()->subMinute()->toDateTimeString());

    // ...but the incoming change claims to be hours ahead of the server's
    // own clock, e.g. a device with a badly misconfigured timezone. Without
    // the clock-skew guard this would look "newer" and be safe to apply
    // anyway -- this test is really about the reverse case below.
    $isStale = callProtectedMethod($service, 'isStaleChange', [
        $model, ['updated_at' => now()->addHours(5)->toDateTimeString()],
    ]);

    expect($isStale)->toBeFalse();
});

test('isStaleChange does not silently drop data when clock skew makes a real edit look stale', function () {
    $service = new PendingChangesService;

    // Simulates the exact failure mode that motivated the guard: the stored
    // updated_at looks far in the future relative to the server's clock
    // (e.g. it was itself written by a device with a skewed clock/timezone
    // earlier), which would make any genuinely newer incoming edit compare
    // as "older" under a naive comparison and get wrongly discarded.
    $model = makeTimestampedModel(now()->addHours(5)->toDateTimeString());

    $isStale = callProtectedMethod($service, 'isStaleChange', [
        $model, ['updated_at' => now()->toDateTimeString()],
    ]);

    expect($isStale)->toBeFalse();
});
