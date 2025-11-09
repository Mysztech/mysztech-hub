<?php

namespace App\Filament\Customer\Resources\PrinterSettings\Pages;

use App\Filament\Customer\Resources\PrinterSettings\PrinterSettingResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePrinterSetting extends CreateRecord
{
    protected static string $resource = PrinterSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->getCancelFormAction(),
            ...(static::canCreateAnother() ? [$this->getCreateAnotherFormAction()] : []),
            $this->getCreateFormAction()
                ->formId('form'),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

}
