<?php

namespace App\Observers;

use App\Enums\TransactionTypeEnum;
use App\Models\InventoryTransaction;

class InventoryTransactionObserver
{
    /**
     * Handle the InventoryTransaction "creating" event.
     * Fix difference_quantity sign for Stock Out/In transactions before saving.
     */
    public function creating(InventoryTransaction $inventoryTransaction): void
    {
        $this->fixDifferenceQuantitySign($inventoryTransaction);
    }

    /**
     * Handle the InventoryTransaction "updating" event.
     */
    public function updating(InventoryTransaction $inventoryTransaction): void
    {
        $this->fixDifferenceQuantitySign($inventoryTransaction);
    }

    /**
     * Handle the InventoryTransaction "created" event.
     */
    public function created(InventoryTransaction $inventoryTransaction): void
    {
        $inventory = $inventoryTransaction->inventory;

        // Update inventory name if not set
        if (empty($inventoryTransaction->name)) {
            $inventoryTransaction->name = $inventory->name;
            $inventoryTransaction->saveQuietly(); // Use saveQuietly to avoid triggering observers again
        }

        // Update the inventory_outlet current_quantity to match stock_after
        if ($inventoryTransaction->outlet_id && $inventoryTransaction->stock_after !== null) {
            //  dd($inventoryTransaction->outlet_id, $inventory->id);
            $inventory->outlets()->updateExistingPivot($inventoryTransaction->outlet_id, [
                'current_quantity' => $inventoryTransaction->stock_after,
            ]);
        }
    }

    /**
     * Handle the InventoryTransaction "updated" event.
     */
    public function updated(InventoryTransaction $inventoryTransaction): void
    {
        //
    }

    /**
     * Handle the InventoryTransaction "deleted" event.
     */
    public function deleted(InventoryTransaction $inventoryTransaction): void
    {
        //
    }

    /**
     * Handle the InventoryTransaction "restored" event.
     */
    public function restored(InventoryTransaction $inventoryTransaction): void
    {
        //
    }

    /**
     * Handle the InventoryTransaction "force deleted" event.
     */
    public function forceDeleted(InventoryTransaction $inventoryTransaction): void
    {
        //
    }

    /**
     * Ensure difference_quantity has the correct sign based on transaction type.
     * Stock Out should always have NEGATIVE difference_quantity.
     * Stock In should always have POSITIVE difference_quantity.
     */
    protected function fixDifferenceQuantitySign(InventoryTransaction $transaction): void
    {
        if ($transaction->difference_quantity === null) {
            return;
        }

        $type = $transaction->type;
        $differenceQty = (float) $transaction->difference_quantity;

        // Handle both enum instance and raw value (from POS sync)
        $typeValue = $type instanceof TransactionTypeEnum ? $type->value : $type;

        // Stock Out: must be negative
        if ($typeValue == TransactionTypeEnum::Out()->value) {
            if ($differenceQty > 0) {
                $transaction->difference_quantity = -abs($differenceQty);
            }
        }

        // Stock In: must be positive
        if ($typeValue == TransactionTypeEnum::In()->value) {
            if ($differenceQty < 0) {
                $transaction->difference_quantity = abs($differenceQty);
            }
        }

        // Adjustment: leave as-is (can be positive or negative based on count)
    }
}
