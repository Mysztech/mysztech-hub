<?php

use App\Models\User;

/**
 * A user whose role/permission lookups are stubbed, so no database is needed.
 */
function impersonationUser(bool $isAdminPanelUser, bool $canAccessBackOffice = false): User
{
    $user = new class extends User
    {
        public bool $adminPanelUser = false;

        public bool $backOffice = false;

        public function isAdminPanelUser(): bool
        {
            return $this->adminPanelUser;
        }

        public function can($abilities, $arguments = []): bool
        {
            return $this->backOffice;
        }
    };

    $user->adminPanelUser = $isAdminPanelUser;
    $user->backOffice = $canAccessBackOffice;

    return $user;
}

it('lets only platform admins impersonate', function () {
    expect(impersonationUser(isAdminPanelUser: true)->canImpersonate())->toBeTrue()
        ->and(impersonationUser(isAdminPanelUser: false, canAccessBackOffice: true)->canImpersonate())->toBeFalse();
});

it('only lets a user be impersonated if they can sign in to the customer panel', function () {
    expect(impersonationUser(isAdminPanelUser: false, canAccessBackOffice: true)->canBeImpersonated())->toBeTrue()
        // Staff without back-office access would only land on a 403.
        ->and(impersonationUser(isAdminPanelUser: false, canAccessBackOffice: false)->canBeImpersonated())->toBeFalse()
        // Platform admins can never be impersonated, even with the permission.
        ->and(impersonationUser(isAdminPanelUser: true, canAccessBackOffice: true)->canBeImpersonated())->toBeFalse();
});
