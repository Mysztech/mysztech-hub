<?php

namespace App\Filament\Customer\Resources\DeletedSaleItems\Pages;

use App\Filament\Customer\Resources\DeletedSaleItems\DeletedSaleItemResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateDeletedSaleItem extends CreateRecord
{
    protected static string $resource = DeletedSaleItemResource::class;
}
