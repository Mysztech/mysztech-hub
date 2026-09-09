<?php

namespace App\Jobs;

use App\Events\DataChangeOnServer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Queues a DataChangeOnServer broadcast onto the dedicated "broadcasts.fifo"
 * SQS FIFO queue, so broadcasts are ordered per company (see onGroup() at
 * the dispatch call site in DataChangeEventService) instead of racing on the
 * default queue. DataChangeOnServer itself broadcasts synchronously
 * (ShouldBroadcastNow) once this job is dequeued, so ordering established
 * here by SQS is preserved through to the actual broadcast.
 */
class BroadcastDataChangeJob implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<int, string|int>  $shiftIds
     * @param  array<string, mixed>  $eventData
     */
    public function __construct(
        public array $shiftIds,
        public array $eventData,
    ) {}

    public function handle(): void
    {
        event(new DataChangeOnServer($this->shiftIds, $this->eventData));
    }

    /**
     * SQS FIFO deduplication id: collapses identical payloads for the same
     * shifts sent again within AWS's 5-minute dedup window, so a burst of
     * saves that already produced the same final state doesn't broadcast
     * more than once.
     */
    public function deduplicationId(): string
    {
        return hash('sha256', json_encode([$this->shiftIds, $this->eventData]));
    }
}
