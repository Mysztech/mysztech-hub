<?php

namespace App\Filament\Exports;

use App\Filament\Customer\Pages\SalesByTax;
use App\Filament\Customer\Widgets\SalesByTaxTable;
use App\Helper;
use App\Models\Item;
use App\Models\PaymentType;
use App\Models\Receipt;
use App\Models\Tax;
use App\Models\TaxExport;
use App\Models\TaxSummary;
use App\Services\ExportQueryService;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;


class SalesByTaxExporter extends Exporter
{
    protected static ?string $model = TaxSummary::class;

    public static function modifyQuery(Builder $query): Builder
    {
        return static::queryForFilters($query, session()->get(SalesByTax::getSharedFiltersSessionKey()));
    }

    /**
     * @param  array<string, mixed>|null  $filterData  the dashboard filters, from the page's session or the Create Report form
     */
    public static function queryForFilters(Builder $query, ?array $filterData): Builder
    {
        // Get the base query and apply it to our model
        $baseQuery = SalesByTaxTable::generateQuery($filterData);

        // Log::info('Export Query SQL: ' . $baseQuery->toSql());
        // Log::info('Export Query Bindings: ', $baseQuery->getBindings());

        // Copy the query structure to our model query
        $query->getQuery()->from = $baseQuery->getQuery()->from;
        $query->getQuery()->joins = $baseQuery->getQuery()->joins;
        $query->getQuery()->wheres = $baseQuery->getQuery()->wheres;
        $query->getQuery()->groups = $baseQuery->getQuery()->groups;
        $query->getQuery()->orders = $baseQuery->getQuery()->orders;
        $query->getQuery()->columns = $baseQuery->getQuery()->columns;
        $query->getQuery()->bindings = $baseQuery->getQuery()->bindings;
        // Log::info('Full Export Query SQL: ' . $query->toSql());
        return $query;
    }

    public static function getColumns(): array
    {

        return [
            ExportColumn::make('name')
                ->label('Tax'),

            ExportColumn::make('payment_transactions')
                ->default(0)
                ->label('Taxable products sold quantity'),

            ExportColumn::make('payment_amount')
                ->default(0)
                ->label('Taxable sales')
                ->formatStateUsing(fn($state) => number_format((float)$state, 2)),

            ExportColumn::make('total_tax_amount')
                ->default(0)
                ->label('Tax amount')
                ->formatStateUsing(fn($state) => number_format((float)$state, 2)),

            ExportColumn::make('net_amount')
                ->default(0)
                ->label('Net sales')
                ->formatStateUsing(fn($state) => number_format((float)$state, 2)),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your sales by tax export has completed and ' . number_format($export->successful_rows) . ' ' . str('row')->plural($export->successful_rows) . ' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' ' . str('row')->plural($failedRowsCount) . ' failed to export.';
        }

        return $body;
    }
}
