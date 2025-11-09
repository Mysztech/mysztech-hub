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
}
