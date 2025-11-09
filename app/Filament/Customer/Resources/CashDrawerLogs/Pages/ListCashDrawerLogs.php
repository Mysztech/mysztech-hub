<?php

namespace App\Filament\Customer\Resources\CashDrawerLogs\Pages;

use App\Filament\Customer\Resources\CashDrawerLogs\CashDrawerLogResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCashDrawerLogs extends ListRecords
{
    protected static string $resource = CashDrawerLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Actions\CreateAction::make(),
        ];
    }
}
