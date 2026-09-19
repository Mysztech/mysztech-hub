<?php

namespace App\Broadcasting;

use App\Models\PusherTriggerLog;
use Illuminate\Broadcasting\Broadcasters\PusherBroadcaster;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The Pusher/Reverb broadcaster, recording every push that throws.
 *
 * Laravel broadcasts an event before it runs that event's listeners, so the
 * wildcard listener behind pusher_trigger_logs (PusherTriggerLogServiceProvider)
 * only ever sees pushes that did not throw. Watching the driver's own
 * broadcast() is the one place that sees every push, synchronous
 * (ShouldBroadcastNow) or queued, together with the error.
 *
 * The failed row is written synchronously, not through the queue: the queue
 * may be part of the problem, and this already runs in a worker or request.
 * The original exception is always rethrown so retries and failed-job
 * handling behave exactly as before.
 */
class TracedPusherBroadcaster extends PusherBroadcaster
{
    /** Payloads above this are stored as a note instead of the JSON itself. */
    private const MAX_STORED_PAYLOAD_BYTES = 65536;

    public function broadcast(array $channels, $event, array $payload = [])
    {
        try {
            parent::broadcast($channels, $event, $payload);
        } catch (Throwable $e) {
            $this->recordFailure($channels, (string) $event, $payload, $e);

            throw $e;
        }
    }

    /**
     * @param  array<int, mixed>  $channels
     * @param  array<string, mixed>  $payload
     */
    private function recordFailure(array $channels, string $event, array $payload, Throwable $error): void
    {
        try {
            $channelNames = array_values(array_map(fn ($channel) => (string) $channel, $channels));

            // "socket" is the originating socket id Laravel adds; not app data.
            unset($payload['socket']);

            $json = json_encode($payload, JSON_PARTIAL_OUTPUT_ON_ERROR | JSON_UNESCAPED_SLASHES) ?: '{}';
            $bytes = strlen($json);

            PusherTriggerLog::create([
                'event_class' => $event,
                'event_name' => $event,
                'category' => isset($payload['modelName']) && is_string($payload['modelName'])
                    ? $payload['modelName']
                    : class_basename($event),
                'status' => PusherTriggerLog::STATUS_FAILED,
                'error_class' => get_class($error),
                'error_message' => mb_substr($error->getMessage(), 0, 2000),
                'payload_bytes' => $bytes,
                'channels' => $channelNames,
                'payload' => $bytes <= self::MAX_STORED_PAYLOAD_BYTES
                    ? $payload
                    : ['_omitted' => "Payload is {$bytes} bytes; not stored."],
                'payload_hash' => hash('sha256', json_encode([$channelNames, $event, $json])),
                'is_duplicate' => false,
            ]);
        } catch (Throwable $e) {
            // Never let logging a failure hide the failure itself.
            Log::warning('Failed to record failed pusher trigger', [
                'event' => $event,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
