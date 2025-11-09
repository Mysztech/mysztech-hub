<?php

namespace App\Policies;

use App\Models\User;
use App\Models\SaleVariant;
use Illuminate\Auth\Access\HandlesAuthorization;

class SaleVariantPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_sale::variant');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, SaleVariant $saleVariant): bool
    {
        return $user->can('view_sale::variant');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_sale::variant');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, SaleVariant $saleVariant): bool
    {
        return $user->can('update_sale::variant');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, SaleVariant $saleVariant): bool
    {
        return $user->can('delete_sale::variant');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_sale::variant');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, SaleVariant $saleVariant): bool
    {
        return $user->can('force_delete_sale::variant');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_sale::variant');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, SaleVariant $saleVariant): bool
    {
        return $user->can('restore_sale::variant');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_sale::variant');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, SaleVariant $saleVariant): bool
    {
        return $user->can('replicate_sale::variant');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_sale::variant');
    }
}
