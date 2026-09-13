<?php

namespace App\Filament\Customer\Resources\OnlineOrderingSettings\Pages;

use App\Filament\Customer\Resources\OnlineOrderingSettings\OnlineOrderingSettingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOnlineOrderingSettings extends ListRecords
{
    protected static string $resource = OnlineOrderingSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->icon('heroicon-o-plus')];
    }
}
