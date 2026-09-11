<?php

namespace App\Observers;

use App\Models\PrintReceiptCache;
use App\Models\Shift;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class ShiftObserver implements ShouldHandleEventsAfterCommit
{
    /**
     * Delete the shift's print receipt cache as soon as it closes, instead of
     * waiting for the scheduled print-receipt-cache:cleanup-closed-shifts sweep.
     */
    public function updated(Shift $shift): void
    {
        if (! $shift->wasChanged('closed_at') || $shift->closed_at === null) {
            return;
        }

        PrintReceiptCache::deleteForClosedShift($shift->id);
    }
}
