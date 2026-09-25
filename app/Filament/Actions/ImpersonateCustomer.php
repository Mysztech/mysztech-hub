<?php

namespace App\Filament\Actions;

use Filament\Facades\Filament;
use STS\FilamentImpersonate\Actions\Impersonate;

/**
 * Impersonate a customer-panel user from the admin panel: sign in on the customer panel's guard
 * and land on the customer panel. The record must resolve to a User (see impersonateRecord()).
 */
class ImpersonateCustomer extends Impersonate
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->guard(fn (): string => Filament::getPanel('customer')->getAuthGuard())
            ->redirectTo(fn (): string => Filament::getPanel('customer')->getUrl())
            ->withoutSpa();
    }
}
