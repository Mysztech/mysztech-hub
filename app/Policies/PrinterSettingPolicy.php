<?php

namespace App\Policies;

use App\Models\User;
use App\Models\PrinterSetting;
use Illuminate\Auth\Access\HandlesAuthorization;

class PrinterSettingPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_printer::setting');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, PrinterSetting $printerSetting): bool
    {
        return $user->can('view_printer::setting');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_printer::setting');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, PrinterSetting $printerSetting): bool
    {
        return $user->can('update_printer::setting');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, PrinterSetting $printerSetting): bool
    {
        return $user->can('delete_printer::setting');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_printer::setting');
    }
/**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, PrinterSetting $printerSetting): bool
    {
        return $user->can('replicate_printer::setting');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_printer::setting');
    }
}
