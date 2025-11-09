<?php

namespace App\Filament\Customer\Resources\PrintingLogResource\Pages;

use App\Filament\Customer\Resources\PrintingLogResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreatePrintingLog extends CreateRecord
{
    protected static string $resource = PrintingLogResource::class;
}
