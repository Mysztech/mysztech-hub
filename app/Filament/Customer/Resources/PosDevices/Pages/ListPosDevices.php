<?php

namespace App\Filament\Customer\Resources\PosDevices\Pages;

use App\Filament\Customer\Resources\PosDevices\PosDeviceResource;
use App\Services\CompanyCapacityService;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Width;

class ListPosDevices extends ListRecords
{
    protected static string $resource = PosDeviceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->icon('heroicon-o-plus')
                ->closeModalByClickingAway(false)
                ->successNotificationTitle('Pos device created')
                ->modalWidth(Width::Large)
                ->disabled(function (): bool {
                    $company = auth()->user()?->staff?->company;

                    return ! $company || app(CompanyCapacityService::class)->remainingPosDevices($company) === 0;
                })
                ->tooltip(function (): ?string {
                    $company = auth()->user()?->staff?->company;

                    if (! $company) {
                        return 'No company is assigned to this account.';
                    }

                    $remaining = app(CompanyCapacityService::class)->remainingPosDevices($company);

                    return $remaining === null ? null : "{$remaining} POS device slot(s) remaining.";
                }),
        ];
    }
}
