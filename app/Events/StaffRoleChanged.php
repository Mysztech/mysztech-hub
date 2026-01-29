<?php

namespace App\Events;

use App\Models\Staff;
use App\Models\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StaffRoleChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Staff $staff;

    public string $newRoleName;

    public ?User $affectedUser;

    public ?string $redirectUrl;

    /**
     * Create a new event instance.
     */
    public function __construct(Staff $staff, string $newRoleName, ?User $affectedUser = null, ?string $redirectUrl = null)
    {
        $this->staff = $staff;
        $this->newRoleName = $newRoleName;
        $this->affectedUser = $affectedUser;
        $this->redirectUrl = $redirectUrl;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        // Broadcast on a private channel for the affected user
        if ($this->affectedUser) {
            return [
                new PrivateChannel('App.Models.User.'.$this->affectedUser->id),
            ];
        }

        return [];
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'staff_id' => $this->staff->id,
            'staff_name' => $this->staff->user->name,
            'new_role' => $this->newRoleName,
            'message' => "Your role has been changed to: {$this->newRoleName}",
            'redirect_url' => $this->redirectUrl,
        ];
    }

    /**
     * Get the name of the broadcast event.
     */
    public function broadcastAs(): string
    {
        return 'staff.role-changed';
    }
}
