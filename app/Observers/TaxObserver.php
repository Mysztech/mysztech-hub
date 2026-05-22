<?php

namespace App\Observers;

use App\Models\Tax;

class TaxObserver
{
    /**
     * Handle the Tax "deleting" event.
     * Delete all related pivot records before the tax is deleted.
     */
    public function deleting(Tax $tax): void
    {
        // Detach through relationships so KeepsDeletedPivots can intercept
        $tax->items()->detach();
        $tax->categories()->detach();
        $tax->outlets()->detach();
        $tax->orderOptions()->detach();
        $tax->saleItems()->detach();
    }
}
