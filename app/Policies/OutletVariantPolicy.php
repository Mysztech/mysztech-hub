<?php

namespace App\Policies;

use App\Models\User;
use App\Models\OutletVariant;
use Illuminate\Auth\Access\HandlesAuthorization;

class OutletVariantPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_outlet::variant');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, OutletVariant $outletVariant): bool
    {
        return $user->can('view_outlet::variant');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_outlet::variant');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, OutletVariant $outletVariant): bool
    {
        return $user->can('update_outlet::variant');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, OutletVariant $outletVariant): bool
    {
        return $user->can('delete_outlet::variant');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_outlet::variant');
    }
/**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, OutletVariant $outletVariant): bool
    {
        return $user->can('replicate_outlet::variant');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_outlet::variant');
    }
}
