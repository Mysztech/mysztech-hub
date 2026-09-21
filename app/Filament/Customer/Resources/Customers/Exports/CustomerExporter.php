<?php

namespace App\Filament\Customer\Resources\Customers\Exports;

use App\Models\Customer;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;

class CustomerExporter extends Exporter
{
    protected static ?string $model = Customer::class;

    /**
     * The customers list has no filters of its own (only search), so a report is every customer.
     *
     * @param  array<string, mixed>|null  $filterData
     */
    public static function queryForFilters(Builder $query, ?array $filterData): Builder
    {
        return $query;
    }

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('name')
                ->label('Name'),
            ExportColumn::make('email')
                ->label('Email')
                ->formatStateUsing(fn ($state) => blank($state) ? 'N/A' : $state),
            ExportColumn::make('phone_no')
                ->label('Phone No')
                ->formatStateUsing(fn ($state) => blank($state) ? 'N/A' : $state),
            ExportColumn::make('address')
                ->label('Address')
                ->formatStateUsing(fn ($state) => blank($state) ? 'N/A' : $state),
            ExportColumn::make('postcode')
                ->label('Postcode')
                ->formatStateUsing(fn ($state) => blank($state) ? 'N/A' : $state),
            ExportColumn::make('country.name')
                ->label('Country')
                ->formatStateUsing(fn ($state) => blank($state) ? 'N/A' : $state),
            ExportColumn::make('division.name')
                ->label('State')
                ->formatStateUsing(fn ($state) => blank($state) ? 'N/A' : $state),
            ExportColumn::make('city.name')
                ->label('City')
                ->formatStateUsing(fn ($state) => blank($state) ? 'N/A' : $state),
            ExportColumn::make('note')
                ->label('Note')
                ->formatStateUsing(fn ($state) => blank($state) ? 'N/A' : $state),
            ExportColumn::make('created_at')
                ->label('Created At')
                ->formatStateUsing(fn ($state) => $state?->format('Y-m-d H:i:s')),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your customer export has completed and ' . number_format($export->successful_rows) . ' ' . str('row')->plural($export->successful_rows) . ' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' ' . str('row')->plural($failedRowsCount) . ' failed to export.';
        }

        return $body;
    }

    public function getFileName(Export $export): string
    {
        return "customer-list-{$export->getKey()}-{$export->created_at->format('Ymd-His')}";
    }
}
