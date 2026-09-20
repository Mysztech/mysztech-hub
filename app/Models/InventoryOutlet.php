<?php

namespace App\Models;

use App\Observers\InventoryOutletObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

#[ObservedBy(InventoryOutletObserver::class)]
class InventoryOutlet extends Pivot
{
    use HasFactory;

    protected $table = 'inventory_outlet';

    // Disable auto-incrementing since we use composite keys
    public $incrementing = false;

    // No single primary key - using composite key (inventory_id, outlet_id)
    protected $primaryKey = null;

    protected $fillable = [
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

    public function setLowStockThresholdAttribute(mixed $value): void
    {
        $this->attributes['low_stock_threshold'] = $value ?? 0;
    }

    /**
     * Override setKeysForSaveQuery to use the composite primary key (outlet_id, inventory_id)
     * instead of relying on Pivot's foreignKey/relatedKey which are unset in standalone usage.
     *
     * @param  Builder  $query
     * @return Builder
     */
    protected function setKeysForSaveQuery($query)
    {
        return $this->setKeysForSelectQuery($query);
    }

    /**
     * Same composite key for fresh()/refresh(). Pivot's default builds `where `` = ? and `` = ?`
     * here, which broke the data-sync afterCommit callback for every InventoryOutlet update.
     *
     * @param  Builder  $query
     * @return Builder
     */
    protected function setKeysForSelectQuery($query)
    {
        return $query
            ->where('outlet_id', $this->getOriginal('outlet_id', $this->getAttribute('outlet_id')))
            ->where('inventory_id', $this->getOriginal('inventory_id', $this->getAttribute('inventory_id')));
    }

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
