<?php

namespace App\Filament\Customer\Resources\ReceiptSettings\Pages;

use App\Filament\Customer\Resources\ReceiptSettings\ReceiptSettingResource;
use Filament\Resources\Pages\EditRecord;

class EditReceiptSetting extends EditRecord
{
    protected static string $resource = ReceiptSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [

            $this->getCancelFormAction(),
            $this->getSaveFormAction()->formId('form'),
        ];
    }

    
    protected function getFormActions(): array
    {
        return [];
    }
}
