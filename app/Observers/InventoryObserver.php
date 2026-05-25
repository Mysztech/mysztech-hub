<?php

namespace App\Observers;

use App\Models\Inventory;

class InventoryObserver
{
    /**
     * Handle the Inventory "created" event.
     */
    public function created(Inventory $inventory): void
    {
        //
    }

    /**
     * Handle the Inventory "updated" event.
     */
    public function updated(Inventory $inventory): void
    {
        $firstTransaction = $inventory->transactions()->first();

        if ($firstTransaction && $inventory->name != $firstTransaction->name) {
            $inventory->transactions()->update(['name' => $inventory->name]);
        }
    }

    /**
     * Handle the Inventory "deleting" event.
     * Delete all related pivot records before the inventory is deleted.
     */
    public function deleting(Inventory $inventory): void
    {
        // Detach many-to-many relationships
        $inventory->outlets()->detach();
    }

    /**
     * Handle the Inventory "deleted" event.
     */
    public function deleted(Inventory $inventory): void
    {
        //
    }

    /**
     * Handle the Inventory "restored" event.
     */
    public function restored(Inventory $inventory): void
    {
        //
    }

    /**
     * Handle the Inventory "force deleted" event.
     */
    public function forceDeleted(Inventory $inventory): void
    {
        //
    }
}
