<?php

namespace App\Filament\Customer\Resources\PrintingLogResource\Pages;

use Filament\Actions\DeleteAction;
use App\Filament\Customer\Resources\PrintingLogResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPrintingLog extends EditRecord
{
    protected static string $resource = PrintingLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
