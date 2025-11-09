<?php

namespace App\Observers;

use App\Enums\RoleEnum;
use App\Models\RoleGroup;
use App\Traits\DispatchesDataChangeEvents;

class RoleGroupObserver
{
    public function creating(RoleGroup $roleGroup): void
    {
        if (auth()->check() && !auth()->user()->isAdmin()) {
            $roleGroup->company_id = auth()->user()->staff->company_id;
        }
    }
}
