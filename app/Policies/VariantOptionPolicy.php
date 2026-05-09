<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VariantOption;
use Illuminate\Auth\Access\HandlesAuthorization;

class VariantOptionPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_variant::option');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, VariantOption $variantOption): bool
    {
        return $user->can('view_variant::option');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_variant::option');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, VariantOption $variantOption): bool
    {
        return $user->can('update_variant::option');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, VariantOption $variantOption): bool
    {
        return $user->can('delete_variant::option');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_variant::option');
    }
/**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, VariantOption $variantOption): bool
    {
        return $user->can('replicate_variant::option');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_variant::option');
    }
}
