<?php

namespace App\Observers;

use App\Enums\TransactionTypeEnum;
use App\Models\Inventory;
use App\Models\InventoryTransaction;

class InventoryTransactionObserver
{
    /**
     * Handle the InventoryTransaction "creating" event.
     * Fix difference_quantity sign and recalculate quantity/stock_after based on actual pivot value.
     */
    public function creating(InventoryTransaction $inventoryTransaction): void
    {
        // Step 1: Fix the difference_quantity sign
        $this->fixDifferenceQuantitySign($inventoryTransaction);

        // Step 2: Recalculate quantity (before) and stock_after based on actual current pivot quantity
        $this->recalculateQuantities($inventoryTransaction);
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
            $inventory->outlets()->updateExistingPivot($inventoryTransaction->outlet_id, [
                'current_quantity' => $inventoryTransaction->stock_after,
            ]);

            // Update inventory total (sum of all outlet quantities)
            $this->updateInventoryTotal($inventory);
        }
    }

    /**
     * Handle the InventoryTransaction "updated" event.
     */
    public function updated(InventoryTransaction $inventoryTransaction): void
    {
        // If stock_after changed, update the pivot and inventory total
        if ($inventoryTransaction->wasChanged('stock_after')) {
            $inventory = $inventoryTransaction->inventory;

            if ($inventoryTransaction->outlet_id && $inventoryTransaction->stock_after !== null) {
                $inventory->outlets()->updateExistingPivot($inventoryTransaction->outlet_id, [
                    'current_quantity' => $inventoryTransaction->stock_after,
                ]);

                $this->updateInventoryTotal($inventory);
            }
        }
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

    /**
     * Recalculate quantity (before) and stock_after based on actual current pivot quantity.
     * This ensures transactions always reflect the true inventory state.
     */
    protected function recalculateQuantities(InventoryTransaction $transaction): void
    {
        // Skip if no outlet_id or inventory_id
        if (!$transaction->outlet_id || !$transaction->inventory_id) {
            return;
        }

        // Get the actual current quantity from the pivot table
        $inventory = $transaction->inventory;
        if (!$inventory) {
            return;
        }

        $currentPivotQty = $inventory->outlets()
            ->where('outlet_id', $transaction->outlet_id)
            ->first()
            ?->pivot
            ?->current_quantity ?? 0;

        // Update quantity (before) to match actual current pivot quantity
        $transaction->quantity = $currentPivotQty;

        // Get the type value
        $type = $transaction->type;
        $typeValue = $type instanceof TransactionTypeEnum ? $type->value : $type;

        // For Stock Adjustment: stock_after = counted_quantity (the physical count)
        // For Stock In/Out: stock_after = quantity + difference_quantity
        if ($typeValue == TransactionTypeEnum::Adjustment()->value) {
            // Adjustment: stock_after is the counted quantity
            $countedQty = (float) ($transaction->counted_quantity ?? 0);
            $transaction->stock_after = $countedQty;
            // Recalculate difference_quantity based on corrected before value
            $transaction->difference_quantity = $countedQty - $currentPivotQty;
        } else {
            // Stock In/Out: stock_after = quantity + difference_quantity
            $transaction->stock_after = $currentPivotQty + ($transaction->difference_quantity ?? 0);
        }
    }

    /**
     * Update the inventory's total current_quantity (sum of all outlet quantities).
     */
    protected function updateInventoryTotal(Inventory $inventory): void
    {
        $newTotal = $inventory->outlets()->sum('inventory_outlet.current_quantity');

        if (abs(($inventory->current_quantity ?? 0) - $newTotal) > 0.001) {
            $inventory->updateQuietly(['current_quantity' => $newTotal]);
        }
    }
}
