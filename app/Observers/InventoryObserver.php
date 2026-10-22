<?php

namespace App\Observers;

use App\Models\Inventory;
use App\Providers\DataSyncServiceProvider;

class InventoryObserver
{
    /**
     * Handle the Inventory "created" event.
     *
     * Enabling tracking on an item creates the inventory from the item form,
     * i.e. inside a Filament request -- and there DataSyncServiceProvider's
     * tracked-model listeners hand over to FilamentDataSyncProvider, which
     * only broadcasts the record the page itself edits (the Item). The
     * inventory behind it was therefore never pushed, so devices received
     * inventory_outlet rows for an inventory they did not have. Queueing here
     * covers that gap; the queue is keyed per row, so the writes the listeners
     * do handle still broadcast exactly once.
     */
    public function created(Inventory $inventory): void
    {
        DataSyncServiceProvider::dispatchDataChangeEvent($inventory, 'created');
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

        // Same gap as created(): renaming/re-enabling an inventory from the
        // item form reaches no device on its own.
        DataSyncServiceProvider::dispatchDataChangeEvent($inventory, 'updated');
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
