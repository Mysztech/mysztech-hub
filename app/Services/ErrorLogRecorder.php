<?php

namespace App\Services;

use App\Models\ErrorLog;
use App\Models\User;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Copies every server-side error into the error_logs table, so it shows up in
 * the super admin "Error Logs" tab next to the errors the POS devices upload.
 *
 * It listens to Laravel's log events instead of hooking the exception handler,
 * because every error passes through the logger: reported exceptions (the
 * handler logs them at "error"), exceptions caught and passed to report(),
 * queue job failures and plain Log::error() calls.
 *
 * Recording is best-effort. A failure here (the database being down is the
 * likely one) is swallowed so that logging an error can never cause another.
 * When the error happens inside a DB transaction that later rolls back, the
 * row rolls back with it; the laravel.log entry is unaffected.
 */
class ErrorLogRecorder
{
    /** Shown in the Device column, and what the device filter uses to pick server errors. */
    public const DEVICE_NAME = 'Server';

    private const LEVELS = ['error', 'critical', 'alert', 'emergency'];

    private const TRACE_LINES = 25;

    private const MAX_CONTEXT_LENGTH = 4000;

    private static bool $recording = false;

    public function handle(MessageLogged $event): void
    {
        if (self::$recording
            || ! config('logging.error_logs.enabled', true)
            || ! in_array($event->level, self::LEVELS, true)) {
            return;
        }

        self::$recording = true;

        try {
            $this->record($event);
        } catch (Throwable $e) {
            // Below the recorded levels, so this cannot loop back into us.
            Log::warning('Failed to record error log: '.$e->getMessage());
        } finally {
            self::$recording = false;
        }
    }

    private function record(MessageLogged $event): void
    {
        $exception = $event->context['exception'] ?? null;
        $exception = $exception instanceof Throwable ? $exception : null;

        if ($this->isThrottled($event, $exception)) {
            return;
        }

        $user = $this->currentUser();

        ErrorLog::query()->create([
            'description' => json_encode(
                $this->describe($event, $exception),
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR,
            ),
            'device_name' => self::DEVICE_NAME,
            'user_id' => $user?->getKey(),
            'current_user_name' => $user?->name,
        ]);
    }

    /**
     * The same error repeating (a failing loop, a retrying client) would flood
     * the table, so an identical error is only recorded once per window.
     */
    private function isThrottled(MessageLogged $event, ?Throwable $exception): bool
    {
        $seconds = (int) config('logging.error_logs.throttle_seconds', 60);

        if ($seconds <= 0) {
            return false;
        }

        $fingerprint = implode('|', [
            $event->level,
            $exception ? get_class($exception) : '',
            $exception?->getFile(),
            $exception?->getLine(),
            (string) $event->message,
        ]);

        try {
            return ! Cache::add('error-log:'.sha1($fingerprint), true, $seconds);
        } catch (Throwable) {
            // No working cache should not stop the error from being recorded.
            return false;
        }
    }

    /**
     * "message" comes first because the table's Description column shows the
     * start of this JSON.
     *
     * @return array<string, mixed>
     */
    private function describe(MessageLogged $event, ?Throwable $exception): array
    {
        $details = [
            'message' => Str::limit((string) $event->message, 2000),
            'level' => $event->level,
            'source' => app()->runningInConsole() ? 'console' : 'http',
        ];

        if ($exception) {
            $details['exception'] = get_class($exception);
            $details['file'] = $exception->getFile().':'.$exception->getLine();
        }

        if (app()->runningInConsole()) {
            $details['command'] = $_SERVER['argv'][1] ?? null;
        } else {
            // url() leaves the query string out, which can carry signed-URL tokens.
            $details['request'] = request()->method().' '.request()->url();
            $details['ip'] = request()->ip();
        }

        $context = Arr::except($event->context, ['exception']);

        if ($context !== []) {
            $encoded = json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR);
            $details['context'] = strlen((string) $encoded) > self::MAX_CONTEXT_LENGTH
                ? Str::limit((string) $encoded, self::MAX_CONTEXT_LENGTH)
                : $context;
        }

        if ($exception) {
            $details['trace'] = array_map(
                fn (string $line): string => Str::limit($line, 300),
                array_slice(explode("\n", $exception->getTraceAsString()), 0, self::TRACE_LINES),
            );
        }

        return array_filter($details, fn ($value) => $value !== null);
    }

    private function currentUser(): ?User
    {
        try {
            // Resolving the user can query (a Sanctum token lookup), which may
            // be the very thing that just failed.
            $user = auth()->user();
        } catch (Throwable) {
            return null;
        }

        return $user instanceof User ? $user : null;
    }
}
