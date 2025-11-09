<?php

namespace App\Filament\Customer\Resources\PrinterSettings\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Customer\Resources\PrinterSettings\PrinterSettingResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPrinterSettings extends ListRecords
{
    protected static string $resource = PrinterSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->icon('heroicon-o-plus'),
            
        ];
    }
    
}
