<?php

namespace App\Events;

use App\Models\KitchenDisplay;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class KitchenDisplayTestMessage implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function __construct(public KitchenDisplay $display) {}

    public function broadcastOn(): array { return [new PrivateChannel('kitchen-display-'.$this->display->id)]; }
    public function broadcastAs(): string { return 'kitchen-display.test'; }
    public function broadcastWith(): array { return ['display_id' => $this->display->id, 'sent_at' => now()->toISOString()]; }
}
