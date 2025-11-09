<?php

namespace App\Filament\Customer\Resources\PaymentTypes\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Customer\Resources\PaymentTypes\PaymentTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPaymentTypes extends ListRecords
{
    protected static string $resource = PaymentTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->icon('heroicon-o-plus'),
        ];
    }
}
