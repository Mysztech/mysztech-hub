<?php

namespace App\Filament\Exports;

use App\Filament\Customer\Pages\SalesByItem;
use App\Models\Item;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class SalesByItemExporter extends Exporter
{
    protected static ?string $model = Item::class;

    public static function queryForFilters(Builder $query, ?array $filterData): Builder
    {
        return SalesByItem::reportQuery($filterData)->orderBy('report_name');
    }

    public static function reportRecords(array $options): Collection
    {
        return self::queryForFilters(Item::query(), $options['filterData'] ?? [])
            ->with('category')
            ->get();
    }

    public static function getColumns(): array
    {
        $money = fn ($state): string => number_format((float) ($state ?? 0), 2);

        return [
            ExportColumn::make('name')->label('Item')->state(fn (Item $record) => $record->report_name),
            ExportColumn::make('sku')->label('SKU'),
            ExportColumn::make('category.name')->formatStateUsing(fn ($state) => $state ?? '-')->label('Category'),
            ExportColumn::make('formatted_quantity')->label('Items Sold')->state(fn (Item $record) => $record->report_quantity)->default(0),
            ExportColumn::make('gross_sale')->label('Gross Sale')->state(fn (Item $record) => $record->report_gross_sales)->formatStateUsing($money)->default(0),
            ExportColumn::make('items_refunded_quantity')->label('Items Refunded')->state(fn (Item $record) => $record->report_refunded_quantity)->default(0),
            ExportColumn::make('items_refunded')->label('Refunds')->state(fn (Item $record) => $record->report_refunds)->formatStateUsing($money)->default(0),
            ExportColumn::make('discounts')->label('Discounts')->state(fn (Item $record) => $record->report_discounts)->formatStateUsing($money)->default(0),
            ExportColumn::make('net_sales')->label('Net Sales')->state(fn (Item $record) => $record->report_net_sales)->formatStateUsing($money)->default(0),
            ExportColumn::make('taxes')->label('Taxes')->state(fn (Item $record) => $record->report_taxes)->formatStateUsing($money)->default(0),
            ExportColumn::make('total_cost')->label('Cost')->state(fn (Item $record) => $record->report_cost)->formatStateUsing($money)->default(0),
            ExportColumn::make('gross_profit')->label('Gross Profits')->state(fn (Item $record) => $record->report_profit)->formatStateUsing($money)->default(0),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your sales by item export has completed and ' . number_format($export->successful_rows) . ' ' . str('row')->plural($export->successful_rows) . ' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' ' . str('row')->plural($failedRowsCount) . ' failed to export.';
        }

        return $body;
    }
}
