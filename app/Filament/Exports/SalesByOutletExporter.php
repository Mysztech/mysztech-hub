<?php

namespace App\Filament\Exports;

use App\Filament\Customer\Pages\SalesByOutlet;
use App\Models\Outlet;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;

class SalesByOutletExporter extends Exporter
{
    protected static ?string $model = Outlet::class;

    public static function modifyQuery(Builder $query): Builder
    {
        return static::queryForFilters($query, session()->get(SalesByOutlet::getSharedFiltersSessionKey()));
    }

    /**
     * @param  array<string, mixed>|null  $filterData  the dashboard filters, from the page's session or the Create Report form
     */
    public static function queryForFilters(Builder $query, ?array $filterData): Builder
    {
        return SalesByOutlet::generateQuery($filterData);
    }

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('name')
                ->label('Outlet'),

            ExportColumn::make('gross_sale_amount')
                ->label('Gross Sales')
                ->default(0),

            ExportColumn::make('refund_amount')
                ->label('Refunds')
                ->default(0),

            ExportColumn::make('discount_amount')
                ->label('Discounts')
                ->default(0),

            ExportColumn::make('net_sale_amount')
                ->label('Net Sales')
                ->default(0),

            ExportColumn::make('tax_amount')
                ->label('Taxes')
                ->default(0),

            ExportColumn::make('payable_amount')
                ->label('Payable Amount')
                ->default(0),

            ExportColumn::make('receipts_count')
                ->label('Total Receipt')
                ->default(0),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your sales by outlet export has completed and '.number_format($export->successful_rows).' '.str('row')->plural($export->successful_rows).' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.number_format($failedRowsCount).' '.str('row')->plural($failedRowsCount).' failed to export.';
        }

        return $body;
    }
}
