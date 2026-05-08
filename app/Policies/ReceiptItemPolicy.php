<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ReceiptItem;
use Illuminate\Auth\Access\HandlesAuthorization;

class ReceiptItemPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_receipt::item');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ReceiptItem $receiptItem): bool
    {
        return $user->can('view_receipt::item');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_receipt::item');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ReceiptItem $receiptItem): bool
    {
        return $user->can('update_receipt::item');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ReceiptItem $receiptItem): bool
    {
        return $user->can('delete_receipt::item');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_receipt::item');
    }
/**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, ReceiptItem $receiptItem): bool
    {
        return $user->can('replicate_receipt::item');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_receipt::item');
    }
}
