<?php

namespace App\Filament\Customer\Resources\ReceiptSettings\Pages;

use App\Filament\Customer\Resources\ReceiptSettings\ReceiptSettingResource;
use Filament\Resources\Pages\CreateRecord;

class CreateReceiptSetting extends CreateRecord
{
    protected static string $resource = ReceiptSettingResource::class;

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
