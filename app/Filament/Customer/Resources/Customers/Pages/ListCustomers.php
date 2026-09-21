<?php

namespace App\Filament\Customer\Resources\Customers\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Customer\Resources\Customers\CustomerResource;
use App\Filament\Customer\Resources\Customers\Exports\CustomerExporter;
use Filament\Actions;
use App\Filament\Actions\ReportExportAction;
use Filament\Resources\Pages\ListRecords;

class ListCustomers extends ListRecords
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->icon('heroicon-o-plus'),
            ReportExportAction::make()
                ->exporter(CustomerExporter::class)
                ->icon('heroicon-o-document-arrow-down')
                ->label('Export')
                ->color('primary')
                ->maxRows(100000),
        ];
    }
}
