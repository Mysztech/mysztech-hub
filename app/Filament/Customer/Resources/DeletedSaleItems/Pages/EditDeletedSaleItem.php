<?php

namespace App\Filament\Customer\Resources\DeletedSaleItems\Pages;

use Filament\Actions\DeleteAction;
use App\Filament\Customer\Resources\DeletedSaleItems\DeletedSaleItemResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditDeletedSaleItem extends EditRecord
{
    protected static string $resource = DeletedSaleItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
