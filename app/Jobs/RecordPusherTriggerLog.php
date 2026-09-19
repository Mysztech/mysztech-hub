<?php

namespace App\Jobs;

use App\Models\PusherTriggerLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Persists a record of every broadcast (Pusher/Reverb) trigger the app
 * fires, so it can be audited from the admin panel. Runs on the queue so
 * capturing it never adds latency to the request/job that actually
 * triggers the broadcast.
 */
class RecordPusherTriggerLog implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<int, string>  $channels
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public string $eventClass,
        public string $eventName,
        public string $category,
        public array $channels,
        public array $payload,
        public string $status = PusherTriggerLog::STATUS_TRIGGERED,
    ) {}

    public function handle(): void
    {
        $hash = hash('sha256', json_encode([$this->channels, $this->eventName, $this->payload]));

        // Same channel+event+payload fingerprint seen again within Laravel's
        // default 5-minute broadcast burst window is treated as a duplicate
        // trigger, mirroring the dedup window BroadcastDataChangeJob already
        // uses for SQS FIFO deduplication.
        $original = PusherTriggerLog::where('payload_hash', $hash)
            ->where('created_at', '>=', now()->subMinutes(5))
            ->oldest()
            ->first();

        PusherTriggerLog::create([
            'event_class' => $this->eventClass,
            'event_name' => $this->eventName,
            'category' => $this->category,
            'status' => $this->status,
            'error_message' => $this->status === PusherTriggerLog::STATUS_NO_CHANNELS
                ? 'The event returned no channels, so Laravel skipped the push (nothing was sent).'
                : null,
            'channels' => $this->channels,
            'payload' => $this->payload,
            'payload_hash' => $hash,
            'is_duplicate' => (bool) $original,
            'duplicate_of_id' => $original?->id,
        ]);
    }
}
