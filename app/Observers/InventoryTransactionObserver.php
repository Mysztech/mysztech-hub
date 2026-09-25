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

        // If difference_quantity was changed, recalculate total_cost
        if ($inventoryTransaction->isDirty('difference_quantity')) {
            $this->recalculateTotalCost($inventoryTransaction);
        }
    }

    /**
     * Handle the InventoryTransaction "created" event.
     */
    public function created(InventoryTransaction $inventoryTransaction): void
    {
        $inventory = $inventoryTransaction->inventory;

        // inventory_id is nullable (nullOnDelete), so a transaction can outlive its inventory
        if (! $inventory) {
            return;
        }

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

            if ($inventory && $inventoryTransaction->outlet_id && $inventoryTransaction->stock_after !== null) {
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
     * Ensure difference_quantity has the correct sign and magnitude based on transaction type.
     * Stock In: difference_quantity = +counted_quantity
     * Stock Out: difference_quantity = -counted_quantity
     * Adjustment: leave as-is (handled in recalculateQuantities)
     */
    protected function fixDifferenceQuantitySign(InventoryTransaction $transaction): void
    {
        $type = $transaction->type;

        // Handle both enum instance and raw value (from POS sync)
        $typeValue = $type instanceof TransactionTypeEnum ? $type->value : $type;

        $countedQty = (float) ($transaction->counted_quantity ?? 0);

        // Stock Out: difference_quantity = -counted_quantity
        if ($typeValue == TransactionTypeEnum::Out()->value) {
            if ($countedQty > 0) {
                // Use counted_quantity as source of truth
                $transaction->difference_quantity = -$countedQty;
            } elseif ($transaction->difference_quantity !== null && (float) $transaction->difference_quantity > 0) {
                // Fallback: fix sign if counted_quantity not available
                $transaction->difference_quantity = -abs((float) $transaction->difference_quantity);
            }
        }

        // Stock In: difference_quantity = +counted_quantity
        if ($typeValue == TransactionTypeEnum::In()->value) {
            if ($countedQty > 0) {
                // Use counted_quantity as source of truth
                $transaction->difference_quantity = $countedQty;
            } elseif ($transaction->difference_quantity !== null && (float) $transaction->difference_quantity < 0) {
                // Fallback: fix sign if counted_quantity not available
                $transaction->difference_quantity = abs((float) $transaction->difference_quantity);
            }
        }

        // Adjustment: leave as-is (recalculated in recalculateQuantities based on counted - before)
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

        // Recalculate total_cost based on corrected difference_quantity
        $this->recalculateTotalCost($transaction);
    }

    /**
     * Recalculate total_cost based on unit_cost and difference_quantity.
     * Formula: total_cost = unit_cost × |difference_quantity|
     */
    protected function recalculateTotalCost(InventoryTransaction $transaction): void
    {
        $unitCost = (float) ($transaction->unit_cost ?? 0);
        $differenceQty = abs((float) ($transaction->difference_quantity ?? 0));

        $transaction->total_cost = $unitCost * $differenceQty;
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
