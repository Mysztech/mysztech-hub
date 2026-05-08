<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Models\User;
use App\Models\Outlet;
use Illuminate\Auth\Access\HandlesAuthorization;

class OutletPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can([PermissionEnum::EditGeneralSettings()->value]);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Outlet $outlet): bool
    {
        return $user->can([PermissionEnum::EditGeneralSettings()->value]);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can([PermissionEnum::EditGeneralSettings()->value]);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Outlet $outlet): bool
    {
        return $user->can([PermissionEnum::EditGeneralSettings()->value]);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Outlet $outlet): bool
    {
        return $user->can([PermissionEnum::EditGeneralSettings()->value]);
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can([PermissionEnum::EditGeneralSettings()->value]);
    }
/**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, Outlet $outlet): bool
    {
        return $user->can([PermissionEnum::EditGeneralSettings()->value]);
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can([PermissionEnum::EditGeneralSettings()->value]);
    }
}
