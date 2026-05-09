<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ItemRepresentation;
use Illuminate\Auth\Access\HandlesAuthorization;

class ItemRepresentationPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_item::representation');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ItemRepresentation $itemRepresentation): bool
    {
        return $user->can('view_item::representation');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_item::representation');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ItemRepresentation $itemRepresentation): bool
    {
        return $user->can('update_item::representation');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ItemRepresentation $itemRepresentation): bool
    {
        return $user->can('delete_item::representation');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_item::representation');
    }
/**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, ItemRepresentation $itemRepresentation): bool
    {
        return $user->can('replicate_item::representation');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_item::representation');
    }
}
