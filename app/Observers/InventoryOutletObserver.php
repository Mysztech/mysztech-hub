<?php

namespace App\Observers;

use App\Models\InventoryOutlet;
use App\Models\InventoryTransaction;
use App\Providers\DataSyncServiceProvider;

class InventoryOutletObserver
{
    /**
     * Handle the InventoryOutlet "saving" event.
     *
     * The transaction ledger is the source of truth for stock levels. Force
     * current_quantity to match the latest transaction's stock_after so any
     * write to this pivot (pending-change sync, Filament, etc.) can't leave
     * it out of sync with the ledger it's supposed to mirror. If no
     * transaction exists yet for this pair (e.g. brand new pairing), the
     * incoming value is left alone.
     *
     * Saves that don't touch current_quantity at all (e.g. the bulk
     * low_stock_threshold update from the item form) are left alone too:
     * there is no incoming quantity to reconcile, and rewriting the stored
     * one from the ledger would drag unrelated drift into an edit that never
     * asked for it.
     */
    public function saving(InventoryOutlet $pivot): void
    {
        if (! $pivot->inventory_id || ! $pivot->outlet_id) {
            return;
        }

        if ($pivot->exists && ! $pivot->isDirty('current_quantity')) {
            return;
        }

        $latestTransaction = InventoryTransaction::where('inventory_id', $pivot->inventory_id)
            ->where('outlet_id', $pivot->outlet_id)
            ->whereNotNull('stock_after')
            ->orderByDesc('performed_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();

        if ($latestTransaction) {
            $pivot->current_quantity = $latestTransaction->stock_after;
        }
    }

    /**
     * Handle the InventoryOutlet "created" event.
     *
     * A pivot row is created when inventory tracking is enabled on an item
     * (Inventory::createFromItem() attaches the item's outlets), which happens
     * from the item form -- a Filament request, where the tracked-model
     * listeners bail out. Without this the POS never heard about the row at
     * all, and a threshold set at the same time looked like it only arrived
     * after the first stock-in (the one write the POS itself performed).
     */
    public function created(InventoryOutlet $pivot): void
    {
        DataSyncServiceProvider::dispatchDataChangeEvent($pivot, 'created');
    }

    /**
     * Handle the InventoryOutlet "updated" event.
     *
     * Push the pivot to the POS devices of its outlet, whatever changed on it
     * -- the low_stock_threshold the item form bulk-applies just as much as
     * the quantity. DataSyncServiceProvider's tracked-model listener already
     * does this for API/console writes, but it bails out on Filament requests
     * (FilamentDataSyncProvider takes over there, and that one only broadcasts
     * the record the page itself edits -- the Item, never the pivots behind
     * it). Queueing here covers that gap; the queue is keyed per row, so the
     * writes the listener does handle still broadcast exactly once, once per
     * affected outlet.
     */
    public function updated(InventoryOutlet $pivot): void
    {
        // A row created earlier in the same request (enabling tracking creates
        // the pivots, the item form then applies the threshold to them) is not
        // skipped here on wasRecentlyCreated: applyLowStockThreshold() re-reads
        // the pivots, so the update lands on a different instance of the row
        // that knows nothing about the create, and skipping would drop the push
        // whenever the create was already flushed. Collapsing the two is the
        // queue's job instead -- it keys pivots by their composite key, so both
        // writes share one slot and go out as a single 'created' carrying the
        // threshold.
        DataSyncServiceProvider::dispatchDataChangeEvent($pivot, 'updated');
    }

    /**
     * Handle the InventoryOutlet "saved" event.
     * Keep the parent inventory's total (sum across outlets) in sync too.
     * Only the quantity feeds that total, so a save that left it untouched
     * (threshold-only edits and friends) needs no re-sum.
     */
    public function saved(InventoryOutlet $pivot): void
    {
        if (! $pivot->wasRecentlyCreated && ! $pivot->wasChanged('current_quantity')) {
            return;
        }

        $inventory = $pivot->inventory;

        if (! $inventory) {
            return;
        }

        $newTotal = $inventory->outlets()->sum('inventory_outlet.current_quantity');

        if (abs(($inventory->current_quantity ?? 0) - $newTotal) > 0.001) {
            $inventory->updateQuietly(['current_quantity' => $newTotal]);
        }
    }
}
