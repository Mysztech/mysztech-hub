<?php

namespace App\Filament\Customer\Resources\Timecards\Pages;

use App\Filament\Customer\Resources\Timecards\TimecardResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTimecard extends CreateRecord
{
    protected static string $resource = TimecardResource::class;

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
