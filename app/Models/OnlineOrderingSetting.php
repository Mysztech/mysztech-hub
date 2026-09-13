<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OnlineOrderingSetting extends Model
{
    use HasFactory;
    use HasUlids;

    protected $fillable = [
        'id', 'outlet_id', 'slug', 'is_enabled', 'accepting_orders', 'fulfillment_modes',
        'minimum_order_amount', 'next_order_number', 'categories', 'items', 'qr_payment_image',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'accepting_orders' => 'boolean',
            'fulfillment_modes' => 'array',
            'minimum_order_amount' => 'decimal:3',
            'categories' => 'array',
            'items' => 'array',
        ];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function accepts(string $fulfillmentType): bool
    {
        return $this->is_enabled
            && $this->accepting_orders
            && in_array($fulfillmentType, $this->fulfillment_modes ?? ['pickup'], true);
    }
}
