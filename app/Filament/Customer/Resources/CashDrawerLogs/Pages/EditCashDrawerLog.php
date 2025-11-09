<?php

namespace App\Filament\Customer\Resources\CashDrawerLogs\Pages;

use Filament\Actions\DeleteAction;
use App\Filament\Customer\Resources\CashDrawerLogs\CashDrawerLogResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCashDrawerLog extends EditRecord
{
    protected static string $resource = CashDrawerLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
