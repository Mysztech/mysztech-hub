<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class KitchenTicket extends Model
{
    use HasFactory;
    use HasUlids;

    public const STATUSES = ['queued', 'acknowledged', 'preparing', 'ready', 'served', 'cancelled'];

    protected $fillable = [
        'kitchen_display_id', 'sale_id', 'department_id', 'revision', 'payload_hash', 'payload', 'status',
        'acknowledged_at', 'preparing_at', 'ready_at', 'served_at', 'cancelled_at', 'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array', 'acknowledged_at' => 'datetime', 'preparing_at' => 'datetime',
            'ready_at' => 'datetime', 'served_at' => 'datetime', 'cancelled_at' => 'datetime', 'delivered_at' => 'datetime',
        ];
    }

    public function display(): BelongsTo { return $this->belongsTo(KitchenDisplay::class, 'kitchen_display_id'); }
    public function sale(): BelongsTo { return $this->belongsTo(Sale::class); }
    public function events(): HasMany { return $this->hasMany(KitchenTicketEvent::class); }

    public function transitionTo(string $status, ?int $actorUserId = null): bool
    {
        if (! in_array($status, self::STATUSES, true)) {
            throw ValidationException::withMessages(['status' => 'Unsupported kitchen ticket status.']);
        }
        if (in_array($this->status, ['served', 'cancelled'], true) && $this->status !== $status) {
            throw ValidationException::withMessages(['status' => 'A completed or cancelled ticket cannot be changed.']);
        }
        if ($this->status === $status) {
            return false;
        }

        $from = $this->status;
        $this->status = $status;
        $column = $status.'_at';
        if ($this->{$column} === null && in_array($column, ['acknowledged_at', 'preparing_at', 'ready_at', 'served_at', 'cancelled_at'], true)) {
            $this->{$column} = now();
        }
        $this->save();
        $this->events()->create(['event' => 'status_changed', 'from_status' => $from, 'to_status' => $status, 'actor_user_id' => $actorUserId]);
        return true;
    }
}
