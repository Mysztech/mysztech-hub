<?php

namespace App\Observers;

use App\Models\OrderOption;

class OrderOptionObserver
{
    /**
     * Handle the OrderOption "deleting" event.
     * Delete all related pivot records before the order option is deleted.
     */
    public function deleting(OrderOption $orderOption): void
    {
        // Detach many-to-many relationships
        $orderOption->taxes()->detach();
    }
}
