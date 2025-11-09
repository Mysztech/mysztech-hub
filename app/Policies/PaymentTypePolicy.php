<?php

namespace App\Policies;

use App\Enums\PaymentTypeCategoryEnum;
use App\Enums\PermissionEnum;
use App\Models\User;
use App\Models\PaymentType;
use Illuminate\Auth\Access\HandlesAuthorization;

class PaymentTypePolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can([PermissionEnum::ManagePaymentType()->value]);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, PaymentType $paymentType): bool
    {
        // Dont allow view or edit for cash
        return $user->can([PermissionEnum::ManagePaymentType()->value]) && $paymentType->payment_type_category != PaymentTypeCategoryEnum::Cash()->value;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can([PermissionEnum::ManagePaymentType()->value]);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, PaymentType $paymentType): bool
    {
        return $user->can([PermissionEnum::ManagePaymentType()->value]) && $paymentType->payment_type_category != PaymentTypeCategoryEnum::Cash()->value;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, PaymentType $paymentType): bool
    {
        return $user->can([PermissionEnum::ManagePaymentType()->value])  && $paymentType->payment_type_category != PaymentTypeCategoryEnum::Cash()->value;
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can([PermissionEnum::ManagePaymentType()->value]);
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, PaymentType $paymentType): bool
    {
        return $user->can([PermissionEnum::ManagePaymentType()->value]);
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can([PermissionEnum::ManagePaymentType()->value]);
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, PaymentType $paymentType): bool
    {
        return $user->can([PermissionEnum::ManagePaymentType()->value]);
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can([PermissionEnum::ManagePaymentType()->value]);
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, PaymentType $paymentType): bool
    {
        return $user->can([PermissionEnum::ManagePaymentType()->value]);
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can([PermissionEnum::ManagePaymentType()->value]);
    }
}
