<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class InventoryOutlet extends Model
{
    use HasFactory;
    use HasUuids;
    use KeepsDeletedModels;
    protected $table = 'inventory_outlet';

    protected $fillable = [
        'id',
        'outlet_id',
        'inventory_id',
        'current_quantity',
        'low_stock_threshold',
        'low_stock_notified_at',
        'created_at',
        'updated_at',
        'is_enabled',
    ];

    protected $casts = [
        'current_quantity' => 'decimal:3',
        'low_stock_threshold' => 'decimal:3',
        'low_stock_notified_at' => 'datetime',
        'is_enabled' => 'boolean',
    ];

    /**
     * Get the outlet associated with this inventory record.
     */
    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    /**
     * Get the inventory associated with this outlet record.
     */
    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventory::class);
    }

    public function isLowStock(): bool
    {
        if (! $this->is_enabled) {
            return false;
        }

        if ($this->low_stock_threshold === null) {
            return false;
        }

        return (float) $this->current_quantity <= (float) $this->low_stock_threshold;
    }
}
