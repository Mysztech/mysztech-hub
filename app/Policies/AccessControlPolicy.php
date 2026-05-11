<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\AccessControl;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\HandlesAuthorization;

class AccessControlPolicy
{
    use HandlesAuthorization;

    protected function getGuard(): ?string
    {
        return Filament::getCurrentPanel()?->getAuthGuard();
    }

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('view_any_access_control', $this->getGuard());
    }

    public function view(AuthUser $authUser, AccessControl $accessControl): bool
    {
        return $authUser->can('view_access_control', $this->getGuard());
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('create_access_control', $this->getGuard());
    }

    public function update(AuthUser $authUser, AccessControl $accessControl): bool
    {
        return $authUser->can('update_access_control', $this->getGuard());
    }

    public function delete(AuthUser $authUser, AccessControl $accessControl): bool
    {
        return $authUser->can('delete_access_control', $this->getGuard());
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('delete_any_access_control', $this->getGuard());
    }

}
