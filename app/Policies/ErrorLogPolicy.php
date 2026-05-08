<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ErrorLog;
use Illuminate\Auth\Access\HandlesAuthorization;

class ErrorLogPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->can('view_any_error_log');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ErrorLog $errorLog): bool
    {
        return $user->isAdmin() || $user->can('view_error_log');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->can('create_error_log');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ErrorLog $errorLog): bool
    {
        return $user->isAdmin() || $user->can('update_error_log');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ErrorLog $errorLog): bool
    {
        return $user->isAdmin() || $user->can('delete_error_log');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->isAdmin() || $user->can('delete_any_error_log');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, ErrorLog $errorLog): bool
    {
        return $user->isAdmin() || $user->can('replicate_error_log');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->isAdmin() || $user->can('reorder_error_log');
    }
}
