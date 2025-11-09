<?php

namespace App\Filament\Customer\Resources\Timecards\Pages;

use App\Filament\Customer\Resources\Timecards\TimecardResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTimecards extends ListRecords
{
    protected static string $resource = TimecardResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
