<?php

namespace App\Observers;

use App\Models\InventoryOutlet;
use App\Models\InventoryTransaction;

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
     */
    public function saving(InventoryOutlet $pivot): void
    {
        if (! $pivot->inventory_id || ! $pivot->outlet_id) {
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
     * Handle the InventoryOutlet "saved" event.
     * Keep the parent inventory's total (sum across outlets) in sync too.
     */
    public function saved(InventoryOutlet $pivot): void
    {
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
