<?php

namespace App\Observers;

use App\Models\Supplier;

class SupplierObserver
{
    /**
     * Handle the Supplier "deleting" event.
     * Delete all related pivot records before the supplier is deleted.
     */
    public function deleting(Supplier $supplier): void
    {
        // Detach many-to-many relationships
        $supplier->outlets()->detach();
    }
}
