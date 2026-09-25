<?php

use App\Filament\Admin\Resources\ErrorLogs\ErrorLogResource;
use App\Models\ErrorLog;
use App\Services\ErrorLogRecorder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->createdTable = false;

    // Only the columns the recorder writes; the real migration also needs the
    // users and pos_devices tables for its foreign keys.
    if (! Schema::hasTable('error_logs')) {
        Schema::create('error_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->longText('description')->nullable();
            $table->string('pos_device_id')->nullable();
            $table->string('device_name')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('current_user_name')->nullable();
            $table->timestamps();
        });
        $this->createdTable = true;
    }

    $this->marker = 'error-log-test-'.Str::random(12);

    config([
        'logging.default' => 'null',
        'cache.default' => 'array',
        'logging.error_logs.enabled' => true,
        'logging.error_logs.throttle_seconds' => 60,
    ]);
});

afterEach(function () {
    if ($this->createdTable) {
        Schema::dropIfExists('error_logs');
    } else {
        ErrorLog::query()->where('description', 'like', '%'.$this->marker.'%')->delete();
    }
});

function recordedErrors(string $marker)
{
    return ErrorLog::query()->where('description', 'like', '%'.$marker.'%')->get();
}

it('records a reported exception with its class, location and trace', function () {
    report(new RuntimeException('Boom '.$this->marker));

    $logs = recordedErrors($this->marker);

    expect($logs)->toHaveCount(1);

    $log = $logs->first();
    $details = json_decode($log->description, true);

    expect($log->device_name)->toBe(ErrorLogRecorder::DEVICE_NAME)
        ->and($log->pos_device_id)->toBeNull()
        ->and($details['message'])->toBe('Boom '.$this->marker)
        ->and($details['exception'])->toBe(RuntimeException::class)
        ->and($details['level'])->toBe('error')
        ->and($details['file'])->toContain('ErrorLogRecorderTest.php')
        ->and($details['trace'])->toBeArray()->not->toBeEmpty()
        // "message" leads so the table column shows it first.
        ->and(array_key_first($details))->toBe('message');
});

it('records plain Log::error calls with their context', function () {
    Log::error('Plain '.$this->marker, ['modelName' => 'Sale', 'operation' => 'created']);

    $details = json_decode(recordedErrors($this->marker)->sole()->description, true);

    expect($details['message'])->toBe('Plain '.$this->marker)
        ->and($details['context'])->toBe(['modelName' => 'Sale', 'operation' => 'created'])
        ->and($details)->not->toHaveKey('exception')
        ->and($details)->not->toHaveKey('trace');
});

it('records critical, alert and emergency but not lower levels', function () {
    Log::critical('critical '.$this->marker);
    Log::alert('alert '.$this->marker);
    Log::emergency('emergency '.$this->marker);
    Log::warning('warning '.$this->marker);
    Log::info('info '.$this->marker);

    expect(recordedErrors($this->marker))->toHaveCount(3);
});

it('records an identical error once per throttle window', function () {
    Log::error('Repeating '.$this->marker);
    Log::error('Repeating '.$this->marker);
    Log::error('Repeating '.$this->marker);
    Log::error('Different '.$this->marker);

    expect(recordedErrors($this->marker))->toHaveCount(2);
});

it('records every occurrence when throttling is turned off', function () {
    config(['logging.error_logs.throttle_seconds' => 0]);

    Log::error('Repeating '.$this->marker);
    Log::error('Repeating '.$this->marker);

    expect(recordedErrors($this->marker))->toHaveCount(2);
});

it('records nothing when disabled', function () {
    config(['logging.error_logs.enabled' => false]);

    Log::error('Disabled '.$this->marker);

    expect(recordedErrors($this->marker))->toBeEmpty();
});

it('never lets a failure to record break the code that logged the error', function () {
    Schema::drop('error_logs');

    try {
        Log::error('No table '.$this->marker);
        report(new RuntimeException('No table '.$this->marker));
    } finally {
        // Put the table back so afterEach can clean up.
        Schema::create('error_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->longText('description')->nullable();
            $table->string('pos_device_id')->nullable();
            $table->string('device_name')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('current_user_name')->nullable();
            $table->timestamps();
        });
        $this->createdTable = true;
    }

    expect(recordedErrors($this->marker))->toBeEmpty();
});

it('shows the message rather than the raw JSON in the table summary', function () {
    $description = json_encode(['message' => 'Server said no', 'level' => 'error']);

    expect(ErrorLogResource::summarize($description))->toBe('Server said no')
        // Device uploads are not JSON with a message; left untouched.
        ->and(ErrorLogResource::summarize('Printer offline'))->toBe('Printer offline')
        ->and(ErrorLogResource::summarize('{"code":42}'))->toBe('{"code":42}')
        ->and(ErrorLogResource::summarize(null))->toBe('');
});

it('copies the full description, pretty-printing JSON even when encoded twice', function () {
    $json = json_encode(['message' => 'Server said no', 'path' => '/api/v1/sales']);
    $pretty = json_encode(['message' => 'Server said no', 'path' => '/api/v1/sales'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

    expect(ErrorLogResource::formatDescription($json))->toBe($pretty)
        ->and(ErrorLogResource::formatDescription(json_encode($json)))->toBe($pretty)
        ->and(ErrorLogResource::formatDescription('Printer offline'))->toBe('Printer offline')
        ->and(ErrorLogResource::formatDescription(null))->toBe('');
});
