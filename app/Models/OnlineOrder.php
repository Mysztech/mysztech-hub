<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string|null $payment_receipt
 */
class OnlineOrder extends Model
{
    use HasFactory;
    use HasUlids;

    public const SUBMITTED = 'submitted';

    public const ACCEPTED = 'accepted';

    public const PREPARING = 'preparing';

    public const READY = 'ready';

    public const COMPLETED = 'completed';

    public const CANCELLED = 'cancelled';

    public const PAYMENT_UNPAID = 'unpaid';

    public const PAYMENT_PAID = 'paid';

    public const PAYMENT_REJECTED = 'rejected';

    protected $fillable = [
        'id', 'company_id', 'outlet_id', 'customer_id', 'sale_id', 'receipt_id', 'order_number',
        'public_token', 'idempotency_key', 'source', 'status', 'payment_status', 'payment_method', 'payment_receipt',
        'fulfillment_type', 'customer_name', 'customer_phone', 'customer_email', 'remarks',
        'scheduled_for', 'subtotal', 'discount_amount', 'tax_amount',
        'total_amount', 'fulfillment_snapshot', 'accepted_at', 'ready_at',
        'completed_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_for' => 'datetime',
            'accepted_at' => 'datetime',
            'ready_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'fulfillment_snapshot' => 'array',
            'subtotal' => 'decimal:3',
            'discount_amount' => 'decimal:3',
            'tax_amount' => 'decimal:3',
            'total_amount' => 'decimal:3',
        ];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OnlineOrderItem::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(OnlineOrderEvent::class);
    }

    public function canTransitionTo(string $status): bool
    {
        return match ($this->status) {
            self::SUBMITTED => in_array($status, [self::ACCEPTED, self::CANCELLED], true),
            self::ACCEPTED => in_array($status, [self::PREPARING, self::READY, self::CANCELLED], true),
            self::PREPARING => in_array($status, [self::READY, self::CANCELLED], true),
            self::READY => $status === self::COMPLETED,
            default => false,
        };
    }
}
