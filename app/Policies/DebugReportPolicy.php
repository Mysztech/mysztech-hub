<?php

namespace App\Policies;

use App\Models\User;
use App\Models\DebugReport;
use Illuminate\Auth\Access\HandlesAuthorization;

class DebugReportPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->can('view_any_debug_report');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, DebugReport $debugReport): bool
    {
        return $user->isAdmin() || $user->can('view_debug_report');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->can('create_debug_report');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, DebugReport $debugReport): bool
    {
        return $user->isAdmin() || $user->can('update_debug_report');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, DebugReport $debugReport): bool
    {
        return $user->isAdmin() || $user->can('delete_debug_report');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->isAdmin() || $user->can('delete_any_debug_report');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, DebugReport $debugReport): bool
    {
        return $user->isAdmin() || $user->can('replicate_debug_report');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->isAdmin() || $user->can('reorder_debug_report');
    }
}
