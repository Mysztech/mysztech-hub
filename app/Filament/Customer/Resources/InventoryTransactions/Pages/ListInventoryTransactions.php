<?php

namespace App\Filament\Customer\Resources\InventoryTransactions\Pages;

use App\Filament\Customer\Resources\InventoryTransactions\InventoryTransactionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInventoryTransactions extends ListRecords
{
    protected static string $resource = InventoryTransactionResource::class;
}