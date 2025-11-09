<?php

namespace App\Filament\Admin\Resources\ErrorLogs\Pages;

use App\Filament\Admin\Resources\ErrorLogs\ErrorLogResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListErrorLogs extends ListRecords
{
    protected static string $resource = ErrorLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // No create action for read-only resource
        ];
    }
}