<?php

namespace App\Filament\Customer\Resources\Outlets\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Customer\Resources\Outlets\OutletResource;
use Filament\Actions;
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
                ->icon('heroicon-o-plus'),
        ];
    }
}
