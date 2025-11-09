<?php

namespace App\Filament\Customer\Resources\Timecards\Pages;

use App\Filament\Customer\Resources\Timecards\TimecardResource;
use Filament\Resources\Pages\EditRecord;

class EditTimecard extends EditRecord
{
    protected static string $resource = TimecardResource::class;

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
