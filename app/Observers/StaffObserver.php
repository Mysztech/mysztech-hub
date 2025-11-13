<?php

namespace App\Observers;

use App\Models\Staff;
use App\Enums\RoleEnum;

class StaffObserver
{
    /**
     * Handle the Staff "creating" event.
     */
    public function creating(Staff $staff): void
    {
        if (auth()->check() && !auth()->user()->isAdmin()) {
            $staff->company_id = auth()->user()->staff->company_id;
        }
    }

    // /**
    //  * Handle the Staff "deleting" event.
    //  * Delete all related relationships before the staff record is deleted.
    //  */
    // public function deleting(Staff $staff): void
    // {
    //     // Delete related sales
    //     $staff->sales()->delete();

    //     // Delete related receipts
    //     $staff->receipts()->delete();

    //     // Delete related cash managements
    //     $staff->cashManagements()->delete();

    //     // Delete related timecards
    //     $staff->timecards()->delete();

    //     // Detach outlets relationship
    //     $staff->outlets()->detach();

    //     // Note: For shifts where staff is opened_by or closed_by,
    //     // consider setting those fields to null instead of deleting shifts
    //     // Uncomment below if you want to clear those references:
    //     // $staff->shiftsOpened()->update(['opened_by' => null]);
    //     // $staff->shiftsClosed()->update(['closed_by' => null]);
    // }
}
