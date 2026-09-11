<?php

namespace App\Events;

use App\Models\Shift;
use App\Models\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Broadcasts synchronously (no self-queuing) because it is always fired from
 * inside BroadcastDataChangeJob, which is already running on the dedicated
 * "broadcasts.fifo" SQS queue with the correct MessageGroupId set. Queuing
 * again here would lose that FIFO ordering guarantee.
 */
class DataChangeOnServer implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public string|array $shiftId,
        public array $data,
    ) {}

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        // Support both single shift ID (backward compatibility) and array of shift IDs (batch broadcasting)
        $shiftIds = is_array($this->shiftId) ? $this->shiftId : [$this->shiftId];

        $channels = [];
        foreach ($shiftIds as $shiftId) {
            if ($shiftId) {
                $channels[] = new PrivateChannel('shift-'.$shiftId);
            }
        }

        return $channels;
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        // Ensure all JsonResource objects are converted to arrays
        $data = $this->data;

        // If model is a JsonResource, ensure it's converted to array
        if (isset($data['model']) && is_object($data['model']) && method_exists($data['model'], 'toArray')) {
            $data['model'] = $data['model']->toArray(request());
        }

        return $data;
    }

    // /**
    //  * Determine if this event should broadcast.
    //  */
    // public function broadcastWhen(): bool
    // {
    //     return $this->user->staff->company
    //         ->whereHas('outlets', fn($q) =>
    //         $q->whereHas(
    //             'posDevices',
    //             fn($q) => $q->where('is_active', true)
    //         ))->exists();
    // }
}
