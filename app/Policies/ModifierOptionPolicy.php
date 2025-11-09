<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ModifierOption;
use Illuminate\Auth\Access\HandlesAuthorization;

class ModifierOptionPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_modifier::option');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ModifierOption $modifierOption): bool
    {
        return $user->can('view_modifier::option');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_modifier::option');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ModifierOption $modifierOption): bool
    {
        return $user->can('update_modifier::option');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ModifierOption $modifierOption): bool
    {
        return $user->can('delete_modifier::option');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_modifier::option');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, ModifierOption $modifierOption): bool
    {
        return $user->can('force_delete_modifier::option');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_modifier::option');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, ModifierOption $modifierOption): bool
    {
        return $user->can('restore_modifier::option');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_modifier::option');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, ModifierOption $modifierOption): bool
    {
        return $user->can('replicate_modifier::option');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_modifier::option');
    }
}
