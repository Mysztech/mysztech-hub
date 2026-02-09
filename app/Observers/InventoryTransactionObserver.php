<?php

namespace App\Observers;

use App\Models\InventoryTransaction;

class InventoryTransactionObserver
{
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
}
