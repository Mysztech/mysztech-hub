<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ItemOutlet;
use Illuminate\Auth\Access\HandlesAuthorization;

class ItemOutletPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        // dd($user->can('view_any_item::outlet'));
        return $user->can('view_any_item::outlet');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ItemOutlet $itemOutlet): bool
    {
        return $user->can('view_item::outlet');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_item::outlet');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ItemOutlet $itemOutlet): bool
    {
        return $user->can('update_item::outlet');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ItemOutlet $itemOutlet): bool
    {
        return $user->can('delete_item::outlet');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_item::outlet');
    }
/**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, ItemOutlet $itemOutlet): bool
    {
        return $user->can('replicate_item::outlet');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_item::outlet');
    }
}
