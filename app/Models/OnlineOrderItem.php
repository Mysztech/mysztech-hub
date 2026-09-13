<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OnlineOrderItem extends Model
{
    use HasFactory;
    use HasUlids;

    protected $fillable = [
        'id', 'online_order_id', 'item_id', 'inventory_id', 'category_id', 'item_name', 'sku',
        'quantity', 'unit_price', 'modifier_total', 'tax_amount', 'line_total', 'variant_snapshot',
        'modifier_snapshot', 'tax_snapshot', 'remarks',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3', 'unit_price' => 'decimal:3', 'modifier_total' => 'decimal:3',
            'tax_amount' => 'decimal:3', 'line_total' => 'decimal:3', 'variant_snapshot' => 'array',
            'modifier_snapshot' => 'array', 'tax_snapshot' => 'array',
        ];
    }

    public function onlineOrder(): BelongsTo
    {
        return $this->belongsTo(OnlineOrder::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventory::class);
    }
}
