<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Modifier;
use App\Policies\Permissions\ItemsNavPermission;
use Illuminate\Auth\Access\HandlesAuthorization;

class ModifierPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can(ItemsNavPermission::permissions());
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Modifier $modifier): bool
    {
        return $user->can(ItemsNavPermission::permissions());
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can(ItemsNavPermission::permissions());
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Modifier $modifier): bool
    {
        return $user->can(ItemsNavPermission::permissions());
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Modifier $modifier): bool
    {
        return $user->can(ItemsNavPermission::permissions());
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can(ItemsNavPermission::permissions());
    }
/**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, Modifier $modifier): bool
    {
        return $user->can(ItemsNavPermission::permissions());
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can(ItemsNavPermission::permissions());
    }
}
