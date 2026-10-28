<?php

namespace App\Events;

use App\Models\KitchenTicket;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class KitchenTicketChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public KitchenTicket $ticket, public string $change) {}

    public function broadcastOn(): array
    {
        $outletId = $this->ticket->display?->outlet_id;
        return array_filter([
            new PrivateChannel('kitchen-display-'.$this->ticket->kitchen_display_id),
            $outletId ? new PrivateChannel('outlet-'.$outletId) : null,
        ]);
    }

    public function broadcastAs(): string
    {
        return 'kitchen-ticket.'.$this->change;
    }

    public function broadcastWith(): array
    {
        return [
            'ticket_id' => $this->ticket->id,
            'display_id' => $this->ticket->kitchen_display_id,
            'revision' => $this->ticket->revision,
            'status' => $this->ticket->status,
            'updated_at' => $this->ticket->updated_at?->toISOString(),
        ];
    }
}
