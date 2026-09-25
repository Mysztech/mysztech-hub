<?php

use App\Filament\Admin\Resources\PusherTriggerLogs\Pages\ListPusherTriggerLogs;
use App\Models\PusherTriggerLog;
use App\Models\User;
use App\Services\FieldComparison;
use App\Services\PusherTriggerComparison;
use App\Services\PusherTriggerLogReport;
use Filament\Facades\Filament;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema as DbSchema;
use Illuminate\Support\Js;
use Livewire\Livewire;

/**
 * A throwaway synced model with its own table, so the comparison is tested
 * end to end (find the row, build it through a resource, diff it) without
 * depending on any real sync table.
 */
class PusherComparisonRecord extends Model
{
    protected $table = 'pusher_comparison_records';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];
}

class PusherComparisonRecordResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'price' => $this->price,
            'is_active' => $this->is_active,
            'updated_at' => $this->updated_at,
        ];
    }
}

beforeEach(function () {
    $this->createdPermissionTables = false;
    $this->createdLogTable = false;

    if (! DbSchema::hasTable('permissions')) {
        (require database_path('migrations/2024_05_21_181138_create_permission_tables.php'))->up();
        $this->createdPermissionTables = true;
    }

    if (! DbSchema::hasTable('pusher_trigger_logs')) {
        (require database_path('migrations/2026_09_18_000000_create_pusher_trigger_logs_table.php'))->up();
        $this->createdLogTable = true;
    }

    if (! DbSchema::hasColumn('pusher_trigger_logs', 'status')) {
        (require database_path('migrations/2026_09_20_000001_add_status_and_error_to_pusher_trigger_logs_table.php'))->up();
    }

    DbSchema::create('pusher_comparison_records', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name')->nullable();
        $table->decimal('price', 8, 2)->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    // update() bumps updated_at: with a moving clock a second boundary between
    // creating and updating a record would add a difference these tests do not expect.
    Carbon::setTestNow(Carbon::now());

    config([
        'data-sync.tracked_models' => [PusherComparisonRecord::class],
        'data-sync.resource_mapping' => [PusherComparisonRecord::class => PusherComparisonRecordResource::class],
    ]);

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
    Carbon::setTestNow();

    DbSchema::dropIfExists('pusher_comparison_records');

    if ($this->createdLogTable) {
        DbSchema::dropIfExists('pusher_trigger_logs');
    } else {
        PusherTriggerLog::query()->where('category', 'PusherComparisonRecord')->delete();
    }

    if ($this->createdPermissionTables) {
        (require database_path('migrations/2024_05_21_181138_create_permission_tables.php'))->down();
    }

    Auth::guard('admin')->logout();
});

function makeComparisonRecord(array $attributes = []): PusherComparisonRecord
{
    return PusherComparisonRecord::create($attributes + [
        'id' => 'rec-1',
        'name' => 'Latte',
        'price' => 10,
        'is_active' => true,
    ]);
}

/**
 * The model exactly as the broadcast carried it: the resource output, JSON
 * encoded the way it is on its way to Pusher.
 */
function broadcastModelOf(PusherComparisonRecord $record): array
{
    return json_decode((string) json_encode(PusherComparisonRecordResource::make($record)->toArray(request())), true);
}

function makeModelBroadcastLog(array $payload, array $overrides = []): PusherTriggerLog
{
    return PusherTriggerLog::create($overrides + [
        'event_class' => 'App\Events\DataChangeOnServer',
        'event_name' => 'App\Events\DataChangeOnServer',
        'category' => 'PusherComparisonRecord',
        'channels' => ['private-shift-AAA'],
        'payload' => $payload,
        'payload_bytes' => strlen((string) json_encode($payload)),
        'payload_hash' => hash('sha256', (string) json_encode([$payload, microtime()])),
    ]);
}

function fieldRow(array $result, string $field): array
{
    return collect($result['rows'])->firstWhere('field', $field);
}

test('a broadcast that still matches the server row shows nothing differing', function () {
    $record = makeComparisonRecord();
    $log = makeModelBroadcastLog(['event' => 'updated', 'modelName' => 'PusherComparisonRecord', 'model' => broadcastModelOf($record)]);

    $result = app(PusherTriggerComparison::class)->compare($log);

    expect($result['status'])->toBe(PusherTriggerComparison::STATUS_COMPARED)
        ->and($result['model_id'])->toBe('rec-1')
        ->and($result['event'])->toBe('updated')
        ->and($result['differing'])->toBe(0)
        ->and($result['rows'])->not->toBeEmpty()
        ->and($result['current']['name'])->toBe('Latte');
});

test('fields changed on the server after the broadcast are flagged, the others are not', function () {
    $record = makeComparisonRecord();
    $log = makeModelBroadcastLog(['event' => 'updated', 'modelName' => 'PusherComparisonRecord', 'model' => broadcastModelOf($record)]);

    $record->update(['name' => 'Flat White', 'price' => 12.5]);

    $result = app(PusherTriggerComparison::class)->compare($log);

    expect($result['status'])->toBe(PusherTriggerComparison::STATUS_COMPARED)
        ->and($result['differing'])->toBe(2);

    // "existing" is the server row now, "received" what the devices were sent
    expect(fieldRow($result, 'name'))->toMatchArray(['existing' => 'Flat White', 'received' => 'Latte', 'differs' => true])
        ->and(fieldRow($result, 'price')['differs'])->toBeTrue()
        ->and(fieldRow($result, 'is_active')['differs'])->toBeFalse()
        ->and(fieldRow($result, 'id')['differs'])->toBeFalse();
});

test('a broadcast written with different types for the same values is not a difference', function () {
    $record = makeComparisonRecord(['price' => 10]);
    $model = broadcastModelOf($record);
    // the device-facing JSON may carry numbers as strings and booleans as ints
    $model['price'] = '10.00';
    $model['is_active'] = 1;

    $result = app(PusherTriggerComparison::class)->compare(
        makeModelBroadcastLog(['event' => 'created', 'modelName' => 'PusherComparisonRecord', 'model' => $model]),
    );

    expect($result['differing'])->toBe(0);
});

test('a model without an API resource is compared through the model itself', function () {
    config(['data-sync.resource_mapping' => []]);

    $record = makeComparisonRecord();
    $log = makeModelBroadcastLog([
        'event' => 'updated',
        'modelName' => 'PusherComparisonRecord',
        'model' => json_decode((string) json_encode($record->toArray()), true),
    ]);

    $record->update(['name' => 'Mocha']);

    $result = app(PusherTriggerComparison::class)->compare($log);

    expect($result['status'])->toBe(PusherTriggerComparison::STATUS_COMPARED)
        ->and(fieldRow($result, 'name')['differs'])->toBeTrue();
});

test('a record that was deleted after the broadcast says so', function () {
    $record = makeComparisonRecord();
    $log = makeModelBroadcastLog(['event' => 'updated', 'modelName' => 'PusherComparisonRecord', 'model' => broadcastModelOf($record)]);

    $record->delete();

    $result = app(PusherTriggerComparison::class)->compare($log);

    expect($result['status'])->toBe(PusherTriggerComparison::STATUS_ROW_MISSING)
        ->and($result['message'])->toContain('deleted after this broadcast')
        ->and($result['rows'])->toBe([]);
});

test('a delete broadcast for a record that is gone is expected, not a problem', function () {
    $record = makeComparisonRecord();
    $model = broadcastModelOf($record);
    $record->delete();

    $result = app(PusherTriggerComparison::class)->compare(
        makeModelBroadcastLog(['event' => 'deleted', 'modelName' => 'PusherComparisonRecord', 'model' => $model]),
    );

    expect($result['status'])->toBe(PusherTriggerComparison::STATUS_ROW_MISSING)
        ->and($result['message'])->toContain('as expected');
});

test('a broadcast that left the model out shows the server row and explains why', function () {
    makeComparisonRecord();

    $result = app(PusherTriggerComparison::class)->compare(
        makeModelBroadcastLog(['event' => 'updated', 'modelName' => 'PusherComparisonRecord', 'model' => null, 'id' => 'rec-1', 'fetchUsingAPI' => true]),
    );

    expect($result['status'])->toBe(PusherTriggerComparison::STATUS_NOT_IN_PAYLOAD)
        ->and($result['message'])->toContain('too large')
        ->and($result['model_id'])->toBe('rec-1')
        ->and($result['differing'])->toBe(0)
        ->and(fieldRow($result, 'name'))->toMatchArray(['existing' => 'Latte', 'received' => null]);
});

test('events that are not model broadcasts cannot be compared', function () {
    $log = makeModelBroadcastLog(['staff_id' => 5, 'message' => 'Your role has been changed']);

    expect(app(PusherTriggerComparison::class)->isComparable($log))->toBeFalse()
        ->and(app(PusherTriggerComparison::class)->compare($log)['status'])->toBe(PusherTriggerComparison::STATUS_UNSUPPORTED);
});

test('a payload with no record id or an unknown model is reported, not guessed at', function () {
    $noId = makeModelBroadcastLog(['event' => 'updated', 'modelName' => 'PusherComparisonRecord', 'model' => ['name' => 'x']]);
    $unknown = makeModelBroadcastLog(['event' => 'updated', 'modelName' => 'NoSuchModel', 'model' => ['id' => 1]]);

    expect(app(PusherTriggerComparison::class)->compare($noId)['status'])->toBe(PusherTriggerComparison::STATUS_UNRESOLVED)
        ->and(app(PusherTriggerComparison::class)->compare($unknown))->toMatchArray(['status' => PusherTriggerComparison::STATUS_UNRESOLVED])
        ->and(app(PusherTriggerComparison::class)->compare($unknown)['message'])->toContain('NoSuchModel');
});

test('the model name from the payload cannot be used to load an arbitrary class', function () {
    foreach (['..\\Http\\Controllers\\Controller', 'Illuminate\\Foundation\\Auth\\User', 'App\\Models\\User', '../../etc/passwd'] as $name) {
        $result = app(PusherTriggerComparison::class)->compare(
            makeModelBroadcastLog(['event' => 'updated', 'modelName' => $name, 'model' => ['id' => 1]]),
        );

        // names with a namespace or path never resolve; a bare name only inside App\Models
        expect($result['status'])->toBe(PusherTriggerComparison::STATUS_UNRESOLVED, $name);
    }
});

test('the report has the trigger, the differing fields and the full payload and row', function () {
    $record = makeComparisonRecord();
    $log = makeModelBroadcastLog(
        ['event' => 'updated', 'modelName' => 'PusherComparisonRecord', 'model' => broadcastModelOf($record)],
        ['status' => PusherTriggerLog::STATUS_FAILED, 'error_class' => 'Pusher\ApiErrorException', 'error_message' => 'Request entity too large'],
    );

    $record->update(['name' => 'Flat White']);

    $report = PusherTriggerLogReport::forLog($log->fresh());

    expect($report)->toStartWith('PUSHER TRIGGER LOG')
        ->toContain('Event:     App\Events\DataChangeOnServer')
        ->toContain('Category:  PusherComparisonRecord')
        ->toContain('Status:    Failed (failed)')
        ->toContain('Error:     Pusher\ApiErrorException: Request entity too large')
        ->toContain('Channels:  1 (private-shift-AAA)')
        ->toContain('BROADCAST VS SERVER ROW NOW')
        ->toContain('Record: PusherComparisonRecord rec-1   Event: updated')
        ->toContain('1 of 5 fields differ.')
        ->toContain('- name: Flat White -> Latte')
        ->toContain('PAYLOAD SENT')
        ->toContain('"modelName": "PusherComparisonRecord"')
        ->toContain('SERVER ROW NOW')
        ->toContain('"name": "Flat White"');
});

test('the report of an event that is not a model broadcast has no comparison', function () {
    $report = PusherTriggerLogReport::forLog(makeModelBroadcastLog(['message' => 'Your role has been changed']));

    expect($report)->toContain('PAYLOAD SENT')
        ->toContain('Your role has been changed')
        ->not->toContain('BROADCAST VS SERVER ROW NOW')
        ->not->toContain('SERVER ROW NOW');
});

test('the View slide-over compares model broadcasts and has a Copy details button', function () {
    $record = makeComparisonRecord();
    $log = makeModelBroadcastLog(['event' => 'updated', 'modelName' => 'PusherComparisonRecord', 'model' => broadcastModelOf($record)]);
    $record->update(['name' => 'Flat White']);

    $page = Livewire::test(ListPusherTriggerLogs::class)->mountTableAction('view', $log)->assertSuccessful();

    $footer = $page->instance()->getMountedAction()->getModalFooterActions();

    expect(array_keys($footer))->toContain('copyDetails');

    $handler = $footer['copyDetails']->getAlpineClickHandler();

    expect($handler)->toContain('navigator.clipboard.writeText')
        ->toContain('PUSHER TRIGGER LOG')
        // The report is embedded through Js::from(), which escapes ">" (and quotes,
        // "<" and "&") so the text cannot end the click attribute.
        ->toContain(trim((string) Js::from('Flat White -> Latte'), "'"))
        ->not->toContain('Flat White -> Latte');

    // (Action modals are not part of a Livewire test's HTML, so the entry the
    // modal shows is rendered directly.)
    $html = Schema::make($page->instance())
        ->record($log)
        ->components([ViewEntry::make('comparison')->view('filament.admin.pusher-trigger-logs.comparison')])
        ->toHtml();

    expect($html)->toContain('Server row now')
        ->toContain('Broadcast')
        ->toContain('Flat White')
        ->toContain('Latte')
        ->toContain('1 of 5 fields differ')
        ->toContain('differ from what was broadcast');
});

test('the comparison section is only shown for model broadcasts', function () {
    $model = makeModelBroadcastLog(['event' => 'updated', 'modelName' => 'PusherComparisonRecord', 'model' => ['id' => 'rec-1']]);
    $other = makeModelBroadcastLog(['message' => 'hello']);

    expect(app(PusherTriggerComparison::class)->isComparable($model))->toBeTrue()
        ->and(app(PusherTriggerComparison::class)->isComparable($other))->toBeFalse();

    // the slide-over still opens for both
    Livewire::test(ListPusherTriggerLogs::class)
        ->mountTableAction('view', $model)->assertSuccessful()
        ->unmountTableAction()
        ->mountTableAction('view', $other)->assertSuccessful();
});

test('the shared field comparison treats reordered nested data as equal and flags real changes', function () {
    expect(FieldComparison::same(['a' => 1, 'b' => ['x' => 1, 'y' => 2]], ['b' => ['y' => 2, 'x' => 1], 'a' => 1]))->toBeTrue()
        ->and(FieldComparison::same([1, 2], [2, 1]))->toBeFalse()
        ->and(FieldComparison::same(['a' => 1], ['a' => 2]))->toBeFalse()
        ->and(FieldComparison::same(['a' => 1], 'a'))->toBeFalse()
        ->and(FieldComparison::same('10.00', 10))->toBeTrue()
        ->and(FieldComparison::same(true, 1))->toBeTrue()
        ->and(FieldComparison::same('2026-09-20 05:19:23', '2026-09-20 05:19:23.000'))->toBeTrue();
});

test('the shared field comparison shows nested values as JSON and cuts long ones', function () {
    expect(FieldComparison::display(['id' => 1, 'name' => 'é/x']))->toBe('{"id":1,"name":"é/x"}')
        ->and(FieldComparison::display(null))->toBe('null')
        ->and(FieldComparison::display(false))->toBe('false')
        ->and(FieldComparison::display(str_repeat('a', 50), 10))->toBe('aaaaaaaaaa...')
        ->and(FieldComparison::display(str_repeat('a', 50)))->toHaveLength(50);

    $rows = FieldComparison::rows(['a' => ['k' => 1]], ['a' => ['k' => 2], 'b' => 'only-received']);

    expect(collect($rows)->firstWhere('field', 'a'))->toMatchArray(['existing' => '{"k":1}', 'received' => '{"k":2}', 'differs' => true])
        // a field only one side has is listed but not counted as a difference
        ->and(collect($rows)->firstWhere('field', 'b'))->toMatchArray(['existing' => null, 'received' => 'only-received', 'differs' => false]);
});
