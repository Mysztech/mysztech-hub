<?php

namespace App\Filament\Customer\Resources\DeletedSaleItems\Pages;

use App\Filament\Customer\Resources\DeletedSaleItems\DeletedSaleItemResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListDeletedSaleItems extends ListRecords
{
    protected static string $resource = DeletedSaleItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Actions\CreateAction::make(),
        ];
    }
}
