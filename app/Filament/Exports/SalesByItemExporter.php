<?php

namespace App\Filament\Exports;

use App\Enums\ItemSoldByEnum;
use App\Filament\Customer\Pages\SalesByItem;
use App\Models\Item;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;

class SalesByItemExporter extends Exporter
{
    protected static ?string $model = Item::class;

    /**
     * The report page owns the filtering, so the export always matches what is
     * on screen — including SalesByItem::excludeCancelledReceipts(), which keeps
     * line items of cancelled (voided) receipts out of every column below.
     *
     * The columns below read $record->receiptItems, and generateQuery() eager
     * loads that relation with the very same constraints, so nothing here may
     * re-filter (or re-eager-load) the relation: doing so would silently bring
     * the cancelled lines back into the totals.
     *
     * @param  array<string, mixed>|null  $filterData  the dashboard filters chosen in the Create New Report form
     */
    public static function queryForFilters(Builder $query, ?array $filterData): Builder
    {
        return SalesByItem::generateQuery($filterData)
            ->orderBy('name');
    }

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('name')
                ->label('Item'),

            ExportColumn::make('sku')
                ->label('SKU'),

            ExportColumn::make('category.name')
                ->formatStateUsing(fn($state) => $state == null ? '-' : $state)
                ->label('Category'),

            ExportColumn::make('formatted_quantity')
                ->label('Items Sold')
                ->state(function (Item $record) {
                    $state = $record->receiptItems
                        ->where('is_refunded', false)
                        ->sum('quantity');

                    // If no quantity, return 0
                    if ($state == 0) {
                        return 0;
                    }

                    // Import the enum
                    $itemEnum = ItemSoldByEnum::class;

                    // Format based on sold_by type using the enum
                    if ($record->sold_by == $itemEnum::Item()->value) {
                        return (int) $state;
                    } else if ($record->sold_by == $itemEnum::Measurement()->value) {
                        return number_format((float) $state, 3);
                    }

                    // Default to float if sold_by is not set or is something else
                    return number_format((float) $state, 3);
                })
                ->default(0),

            ExportColumn::make('gross_sale')
                ->state(function (Item $record) {
                    return $record->receiptItems
                        ->where('is_refunded', false)
                        ->sum('gross_amount');
                })
                ->formatStateUsing(fn($state) => number_format($state, 2))
                ->label('Gross Sale')->default(0),

            ExportColumn::make('items_refunded_quantity')
                ->state(function (Item $record) {
                    return $record->receiptItems
                        ->where('is_refunded', true)
                        ->sum('quantity');
                })
                ->label('Items Refunded')->default(0),

            ExportColumn::make('items_refunded')
                ->state(function (Item $record) {
                    return $record->receiptItems
                        ->where('is_refunded', true)
                        ->sum('price');
                })
                ->formatStateUsing(fn($state) => number_format($state, 2))
                ->label('Refunds')->default(0),

            ExportColumn::make('discounts')
                ->state(function (Item $record) {
                    return $record->receiptItems
                        ->where('is_refunded', false)
                        ->sum('total_discount');
                })
                ->formatStateUsing(fn($state) => number_format($state, 2))
                ->label('Discounts')->default(0),

            ExportColumn::make('net_sales')
                ->state(function (Item $record) {
                    return $record->receiptItems
                        ->where('is_refunded', false)
                        ->sum('net_sale');
                })
                ->formatStateUsing(fn($state) => number_format($state, 2))
                ->label('Net Sales')->default(0),

            ExportColumn::make('taxes')
                ->state(function (Item $record) {
                    return $record->receiptItems
                        ->where('is_refunded', false)
                        ->sum('total_tax');
                })
                ->formatStateUsing(fn($state) => number_format($state, 2))
                ->label('Taxes')->default(0),

            ExportColumn::make('total_cost')
                ->state(function (Item $record) {
                    return $record->receiptItems
                        ->where('is_refunded', false)
                        ->sum(fn($receiptItem) => $receiptItem->quantity * $record->cost);
                })
                ->formatStateUsing(fn($state) => number_format($state, 2))
                ->label('Cost')->default(0),

            ExportColumn::make('gross_profit')
                ->state(function (Item $record) {
                    $netSales = $record->receiptItems
                        ->where('is_refunded', false)
                        ->sum('net_sale');

                    $totalCost = $record->receiptItems
                        ->where('is_refunded', false)
                        ->sum(fn($receiptItem) => $receiptItem->quantity * $record->cost);

                    return $netSales - $totalCost;
                })
                ->formatStateUsing(fn($state) => number_format($state, 2))
                ->label('Gross Profits')->default(0),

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
