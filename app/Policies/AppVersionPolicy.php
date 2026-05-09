<?php

namespace App\Policies;

use App\Models\User;
use App\Models\AppVersion;
use Illuminate\Auth\Access\HandlesAuthorization;

class AppVersionPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->can('view_any_app_version');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, AppVersion $appVersion): bool
    {
        return $user->isAdmin() || $user->can('view_app_version');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->can('create_app_version');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, AppVersion $appVersion): bool
    {
        return $user->isAdmin() || $user->can('update_app_version');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, AppVersion $appVersion): bool
    {
        return $user->isAdmin() || $user->can('delete_app_version');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->isAdmin() || $user->can('delete_any_app_version');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, AppVersion $appVersion): bool
    {
        return $user->isAdmin() || $user->can('replicate_app_version');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->isAdmin() || $user->can('reorder_app_version');
    }
}
