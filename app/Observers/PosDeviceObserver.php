<?php

namespace App\Observers;

use App\Models\Outlet;
use App\Models\PosDevice;
use App\Models\Staff;
use App\Services\CompanyCapacityService;
use Illuminate\Validation\ValidationException;

class PosDeviceObserver
{
    public function creating(PosDevice $posDevice): void
    {
        if (! $posDevice->outlet_id) {
            return;
        }

        $outlet = Outlet::query()->withoutGlobalScopes()->find($posDevice->outlet_id);

        if (! $outlet) {
            throw ValidationException::withMessages([
                'outlet_id' => 'The selected outlet does not exist.',
            ]);
        }

        app(CompanyCapacityService::class)->assertCanCreatePosDevice($outlet);
    }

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
        // find staff that has current shift with this pos device id
        if ($posDevice->isDirty('is_active') && $posDevice->is_active == false) {
            $shifts = $posDevice->shifts()->pluck('id')->toArray();
            // find staff that has current shift with this pos device id
            $staffs = Staff::whereIn('current_shift_id', $shifts)->get();
            foreach ($staffs as $staff) {
                $staff->current_shift_id = null;
                $staff->save();
            }
        }
    }
}
