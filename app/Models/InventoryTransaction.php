<?php

namespace App\Models;

use App\Enums\TransactionTypeEnum;
use App\Observers\InventoryTransactionObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

#[ObservedBy(InventoryTransactionObserver::class)]
class InventoryTransaction extends Model
{
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;

    protected $fillable = [
        'id',
        'inventory_id',
        'company_id',
        'outlet_id',
        'type',
        'reason',
        'quantity', //prev quantity before adjustment
        'counted_quantity',
        'difference_quantity',
        'unit_cost',
        'total_cost',
        'supplier_id',
        'performed_by_id',
        'performed_at',
        'notes',
        'created_at',
        'updated_at',
        'stock_after',
        'name'
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'counted_quantity' => 'decimal:3',
        'difference_quantity' => 'decimal:3',
        'stock_after' => 'decimal:3',
        'unit_cost' => 'decimal:4',
        'total_cost' => 'decimal:4',
        'performed_at' => 'datetime',
        'type' => TransactionTypeEnum::class,
    ];

    protected $appends = [
        'additions',
        'deductions',
    ];
    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventory::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'performed_by_id');
    }

    // ==================== Accessors ====================

    /**
     * Get the additions value (Stock In or positive Adjustment).
     * Returns null if this transaction is a deduction.
     */
    public function getAdditionsAttribute(): ?float
    {
        $type = TransactionTypeEnum::tryFrom($this->getRawOriginal('type'));

        // Stock In - use counted_quantity
        if ($type === TransactionTypeEnum::In()) {
            return (float) $this->counted_quantity;
        }

        // Stock Adjustment with positive difference
        if ($type === TransactionTypeEnum::Adjustment() && $this->difference_quantity > 0) {
            return (float) $this->difference_quantity;
        }

        return null;
    }

    /**
     * Get the deductions value (Stock Out or negative Adjustment).
     * Returns absolute value (positive number) or null if this transaction is an addition.
     */
    public function getDeductionsAttribute(): ?float
    {
        $type = TransactionTypeEnum::tryFrom($this->getRawOriginal('type'));

        // Stock Out - use absolute value
        if ($type === TransactionTypeEnum::Out()) {
            return abs((float) $this->difference_quantity);
        }

        // Stock Adjustment with negative difference
        if ($type === TransactionTypeEnum::Adjustment() && $this->difference_quantity < 0) {
            return abs((float) $this->difference_quantity);
        }

        return null;
    }

    /**
     * Check if this transaction is an addition (Stock In or positive Adjustment).
     */
    public function getIsAdditionAttribute(): bool
    {
        return $this->additions !== null;
    }

    /**
     * Check if this transaction is a deduction (Stock Out or negative Adjustment).
     */
    public function getIsDeductionAttribute(): bool
    {
        return $this->deductions !== null;
    }
}
