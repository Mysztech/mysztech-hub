<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KitchenTicketEvent extends Model
{
    use HasFactory;

    protected $fillable = ['kitchen_ticket_id', 'event', 'from_status', 'to_status', 'metadata', 'actor_user_id'];
    protected function casts(): array { return ['metadata' => 'array']; }
    public function ticket(): BelongsTo { return $this->belongsTo(KitchenTicket::class, 'kitchen_ticket_id'); }
}
