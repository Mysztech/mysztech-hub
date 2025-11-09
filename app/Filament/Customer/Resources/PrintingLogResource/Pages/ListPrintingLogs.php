<?php

namespace App\Filament\Customer\Resources\PrintingLogResource\Pages;

use App\Filament\Customer\Resources\PrintingLogResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPrintingLogs extends ListRecords
{
    protected static string $resource = PrintingLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Actions\CreateAction::make(),
        ];
    }
}
