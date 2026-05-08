<?php

namespace App\Policies;

use App\Models\User;
use App\Models\CashManagement;
use Illuminate\Auth\Access\HandlesAuthorization;

class CashManagementPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_cash::management');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, CashManagement $cashManagement): bool
    {
        return $user->can('view_cash::management');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_cash::management');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, CashManagement $cashManagement): bool
    {
        return $user->can('update_cash::management');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, CashManagement $cashManagement): bool
    {
        return $user->can('delete_cash::management');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_cash::management');
    }
/**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, CashManagement $cashManagement): bool
    {
        return $user->can('replicate_cash::management');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_cash::management');
    }
}
