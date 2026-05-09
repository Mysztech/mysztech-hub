<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Models\User;
use App\Models\OrderOption;
use Illuminate\Auth\Access\HandlesAuthorization;

class OrderOptionPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can([PermissionEnum::ManageOrderOption()->value]);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, OrderOption $orderOption): bool
    {
        return $user->can([PermissionEnum::ManageOrderOption()->value]);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can([PermissionEnum::ManageOrderOption()->value]);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, OrderOption $orderOption): bool
    {
        return $user->can([PermissionEnum::ManageOrderOption()->value]);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, OrderOption $orderOption): bool
    {
        return $user->can([PermissionEnum::ManageOrderOption()->value]);
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can([PermissionEnum::ManageOrderOption()->value]);
    }
/**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, OrderOption $orderOption): bool
    {
        return $user->can([PermissionEnum::ManageOrderOption()->value]);
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can([PermissionEnum::ManageOrderOption()->value]);
    }
}
