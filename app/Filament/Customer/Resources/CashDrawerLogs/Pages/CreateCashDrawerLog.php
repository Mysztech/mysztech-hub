<?php

namespace App\Filament\Customer\Resources\CashDrawerLogs\Pages;

use App\Filament\Customer\Resources\CashDrawerLogs\CashDrawerLogResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateCashDrawerLog extends CreateRecord
{
    protected static string $resource = CashDrawerLogResource::class;
}
