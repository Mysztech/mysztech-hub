<?php

namespace App\Observers;

use App\Enums\RoleEnum;
use App\Models\RoleGroup;

class RoleGroupObserver
{
    public function creating(RoleGroup $roleGroup): void
    {
        if (auth()->check() && ! auth()->user()->isAdmin() && $roleGroup->company_id === null) {
            $roleGroup->company_id = auth()->user()->staff->company_id;
        }
    }

    /**
     * Handle the RoleGroup "updated" event.
     * Update the updated_at timestamp for all related staff members.
     */
    public function updated(RoleGroup $roleGroup): void
    {
        $roleGroup->staffs()->each(function ($staff) use ($roleGroup) {
            $roles = $roleGroup->roles;
            $user = $staff->user;
            $user->syncPermissions($roles);
            $staff->user->assignRole(RoleEnum::Staff()->label);
            $user->update(['updated_at' => now()]);
        });
    }

    /**
     * Handle the RoleGroup "deleting" event.
     * Delete all related relationships before the role group is deleted.
     */
    public function deleting(RoleGroup $roleGroup): void
    {
        //     // Delete all staff members assigned to this role group
        //     $roleGroup->staffs()->delete();

        // Detach outlets relationship
        $roleGroup->outlets()->detach();
    }
}
