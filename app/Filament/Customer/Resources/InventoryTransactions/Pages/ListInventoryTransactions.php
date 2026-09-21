<?php

namespace App\Filament\Customer\Resources\InventoryTransactions\Pages;

use App\Filament\Actions\ReportExportAction;
use App\Filament\Customer\Resources\InventoryTransactions\InventoryTransactionResource;
use App\Filament\Customer\Resources\InventoryTransactions\Exports\InventoryTransactionExporter;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInventoryTransactions extends ListRecords
{
    protected static string $resource = InventoryTransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ReportExportAction::make()
                ->exporter(InventoryTransactionExporter::class),
        ];
    }
}