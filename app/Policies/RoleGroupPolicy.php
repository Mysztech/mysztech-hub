<?php

namespace App\Policies;

use App\Enums\RoleEnum;
use App\Models\RoleGroup;
use App\Models\User;
use App\Policies\Permissions\EmployeeNavPermission;
use Illuminate\Auth\Access\Response;

class RoleGroupPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can(...EmployeeNavPermission::permissions()) || $user->isAdmin();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, RoleGroup $roleGroup): bool
    {
        return $user->can(...EmployeeNavPermission::permissions()) || $user->isAdmin();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can(...EmployeeNavPermission::permissions()) || $user->isAdmin();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, RoleGroup $roleGroup): bool
    {
        return $user->can(...EmployeeNavPermission::permissions()) || $user->isAdmin();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, RoleGroup $roleGroup): bool
    {
        return $user->can(...EmployeeNavPermission::permissions()) || $user->isAdmin();
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, RoleGroup $roleGroup): bool
    {
        return $user->can(...EmployeeNavPermission::permissions()) || $user->isAdmin();
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, RoleGroup $roleGroup): bool
    {
        return $user->can(...EmployeeNavPermission::permissions()) || $user->isAdmin();
    }
}
