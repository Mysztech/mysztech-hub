<?php

use App\Services\DataChangeEventService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

function optimizeBroadcastPayload(array $eventData, array $shiftIds): array
{
    $model = new class extends Model
    {
        // ULID keys, like the app's real models (HasUlids).
        public $incrementing = false;

        protected $keyType = 'string';
    };
    $model->setRawAttributes(['id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV'], true);

    $method = new ReflectionMethod(DataChangeEventService::class, 'optimizePayloadSize');

    return $method->invoke(new DataChangeEventService, $eventData, $model, $shiftIds);
}

function makeShiftIds(int $count): array
{
    return array_map(fn () => (string) Str::ulid(), range(1, $count));
}

function makeEventData(array $model): array
{
    return ['event' => 'updated', 'modelName' => 'Item', 'model' => $model];
}

test('a payload above the old 8KB limit is now sent whole, up to Reverb\'s limit', function () {
    $eventData = makeEventData(['blob' => str_repeat('a', 8500)]);

    expect(optimizeBroadcastPayload($eventData, makeShiftIds(1)))->toBe($eventData);
});

test('a payload that cannot fit Reverb\'s request limit falls back to fetching via API', function () {
    $result = optimizeBroadcastPayload(makeEventData(['blob' => str_repeat('a', 9500)]), makeShiftIds(1));

    expect($result)->toMatchArray([
        'model' => null,
        'id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV',
        'fetchUsingAPI' => true,
    ]);
});

test('the channel list counts against the limit, so a big fan-out trims a payload that fits alone', function () {
    $eventData = makeEventData(['blob' => str_repeat('a', 6000)]);

    expect(optimizeBroadcastPayload($eventData, makeShiftIds(1)))->toBe($eventData)
        ->and(optimizeBroadcastPayload($eventData, makeShiftIds(100)))->toHaveKey('fetchUsingAPI', true);
});

test('the payload is measured after being JSON-encoded into the request body (escaped twice)', function () {
    // ~8.0KB as plain JSON, but every quote is escaped again inside the request body.
    $eventData = makeEventData(['blob' => str_repeat('"', 4000)]);

    expect(strlen(json_encode($eventData)))->toBeLessThan(8976)
        ->and(optimizeBroadcastPayload($eventData, makeShiftIds(1)))->toHaveKey('fetchUsingAPI', true);
});

test('the limit follows the configured Reverb max request size', function () {
    $eventData = makeEventData(['blob' => str_repeat('a', 15000)]);

    expect(optimizeBroadcastPayload($eventData, makeShiftIds(1)))->toHaveKey('fetchUsingAPI', true);

    config(['reverb.servers.reverb.max_request_size' => 20000]);

    expect(optimizeBroadcastPayload($eventData, makeShiftIds(1)))->toBe($eventData);
});
