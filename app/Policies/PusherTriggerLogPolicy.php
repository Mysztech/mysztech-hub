<?php

namespace App\Policies;

use App\Models\PusherTriggerLog;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class PusherTriggerLogPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->can('view_any_pusher_trigger_log');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, PusherTriggerLog $pusherTriggerLog): bool
    {
        return $user->isAdmin() || $user->can('view_pusher_trigger_log');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->can('create_pusher_trigger_log');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, PusherTriggerLog $pusherTriggerLog): bool
    {
        return $user->isAdmin() || $user->can('update_pusher_trigger_log');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, PusherTriggerLog $pusherTriggerLog): bool
    {
        return $user->isAdmin() || $user->can('delete_pusher_trigger_log');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->isAdmin() || $user->can('delete_any_pusher_trigger_log');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, PusherTriggerLog $pusherTriggerLog): bool
    {
        return $user->isAdmin() || $user->can('replicate_pusher_trigger_log');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->isAdmin() || $user->can('reorder_pusher_trigger_log');
    }
}
