<?php

use App\Models\PendingChangeTrace;

test('the comparison lists timestamps first, then the fields that differ, and ignores encoding-only differences', function () {
    $trace = new PendingChangeTrace(['meta' => [
        'existing' => ['name' => 'Main', 'next_order_number' => 12, 'is_enabled' => true, 'updated_at' => '2026-09-20 10:00:00', 'address' => 'A'],
        'received' => ['name' => 'Main', 'next_order_number' => '11', 'is_enabled' => 1, 'updated_at' => '2026-09-20 02:00:00', 'extra' => 'only-sent'],
    ]]);

    $rows = collect($trace->comparisonRows())->keyBy('field');

    expect(array_column($trace->comparisonRows(), 'field'))->toBe(['updated_at', 'next_order_number', 'address', 'extra', 'is_enabled', 'name'])
        ->and($rows['updated_at']['differs'])->toBeTrue()
        ->and($rows['next_order_number'])->toMatchArray(['existing' => '12', 'received' => '11', 'differs' => true])
        // true in the database, 1 from the device: the same value
        ->and($rows['is_enabled']['differs'])->toBeFalse()
        ->and($rows['name']['differs'])->toBeFalse()
        // present on one side only: shown, but not reported as a change
        ->and($rows['address'])->toMatchArray(['existing' => 'A', 'received' => null, 'differs' => false])
        ->and($rows['extra'])->toMatchArray(['existing' => null, 'received' => 'only-sent', 'differs' => false]);
});

test('numbers that only differ in formatting are the same value', function () {
    $trace = new PendingChangeTrace(['meta' => [
        'existing' => ['price' => '10.50'],
        'received' => ['price' => 10.5],
    ]]);

    expect($trace->comparisonRows()[0]['differs'])->toBeFalse();
});

test('a trace with nothing to compare has no rows', function () {
    expect((new PendingChangeTrace)->comparisonRows())->toBe([]);
});

test('the stale gap is described in plain words', function () {
    expect((new PendingChangeTrace(['meta' => ['staleBySeconds' => 28812]]))->staleForHumans())->toBe('8h 12s older than the server row')
        ->and((new PendingChangeTrace(['meta' => ['staleBySeconds' => 90]]))->staleForHumans())->toBe('1m 30s older than the server row')
        ->and((new PendingChangeTrace(['meta' => ['staleBySeconds' => -60]]))->staleForHumans())->toBe('1m newer than the server row')
        ->and((new PendingChangeTrace)->staleForHumans())->toBeNull();
});
