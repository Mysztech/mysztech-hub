<?php

namespace App\Filament\Customer\Resources\Outlets\Pages;

use App\Filament\Customer\Resources\Outlets\OutletResource;
use App\Services\CompanyCapacityService;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOutlets extends ListRecords
{
    protected static string $resource = OutletResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->closeModalByClickingAway(false)
                ->successNotificationTitle('Outlet created')
                ->icon('heroicon-o-plus')
                ->disabled(function (): bool {
                    $company = auth()->user()?->staff?->company;

                    return ! $company || ! app(CompanyCapacityService::class)->canCreateOutlet($company);
                })
                ->tooltip(function (): ?string {
                    $company = auth()->user()?->staff?->company;

                    if (! $company) {
                        return 'No company is assigned to this account.';
                    }

                    $remaining = app(CompanyCapacityService::class)->remainingOutlets($company);

                    return $remaining === null ? null : "{$remaining} outlet slot(s) remaining.";
                }),
        ];
    }
}
