<?php

namespace App\Filament\Customer\Resources\Taxes\Pages;

use App\Filament\Customer\Resources\Taxes\TaxResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTax extends CreateRecord
{
    protected static string $resource = TaxResource::class;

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


    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Tax created';
    }
}
