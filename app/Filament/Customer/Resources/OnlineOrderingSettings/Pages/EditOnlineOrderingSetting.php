<?php

namespace App\Filament\Customer\Resources\OnlineOrderingSettings\Pages;

use App\Filament\Customer\Resources\OnlineOrderingSettings\OnlineOrderingSettingResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditOnlineOrderingSetting extends EditRecord
{
    protected static string $resource = OnlineOrderingSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
