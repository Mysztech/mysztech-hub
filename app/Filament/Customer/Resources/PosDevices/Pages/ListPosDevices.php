<?php

namespace App\Filament\Customer\Resources\PosDevices\Pages;

use Filament\Actions\CreateAction;
use Filament\Support\Enums\Width;
use App\Filament\Customer\Resources\PosDevices\PosDeviceResource;
use Filament\Actions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\ListRecords;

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
                ->modalWidth(Width::Large),
        ];
    }
}
