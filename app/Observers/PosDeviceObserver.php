<?php

namespace App\Observers;

use App\Models\PosDevice;

class PosDeviceObserver
{
    public function deleting(PosDevice $posDevice): void
    {

        $posDevice->shifts()->withoutGlobalScopes()->delete();

        $posDevice->printerSettings()->withoutGlobalScopes()->delete();

        $posDevice->printingLogs()->withoutGlobalScopes()->delete();

        $posDevice->cashDrawerLogs()->withoutGlobalScopes()->delete();

        $posDevice->errorLogs()->withoutGlobalScopes()->delete();
    }

    public function updated(PosDevice $posDevice): void
    {
        // remove current shift id from staff model if pos device is deactivated
        //find staff that has current shift with this pos device id
        if ($posDevice->isDirty('is_active') && $posDevice->is_active == false) {
            $shifts = $posDevice->shifts()->pluck('id')->toArray();
            //find staff that has current shift with this pos device id
            $staffs = \App\Models\Staff::whereIn('current_shift_id', $shifts)->get();
            foreach ($staffs as $staff) {
                $staff->current_shift_id = null;
                $staff->save();
            }
        }
    }
}
