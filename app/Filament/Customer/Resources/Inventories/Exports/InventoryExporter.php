<?php

namespace App\Filament\Customer\Resources\Inventories\Exports;

use App\Models\Inventory;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;

class InventoryExporter extends Exporter
{
    protected static ?string $model = Inventory::class;

    /**
     * The same rows and order as the Inventory list with no filter applied: enabled inventory, by name.
     *
     * @param  array<string, mixed>|null  $filterData
     */
    public static function queryForFilters(Builder $query, ?array $filterData): Builder
    {
        return $query->where('is_enabled', true)->orderBy('name');
    }

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('name')
                ->label('Item'),
            ExportColumn::make('sku')
                ->label('SKU')
                ->formatStateUsing(fn ($state) => $state ?? '—'),
            ExportColumn::make('barcode')
                ->label('Barcode')
                ->formatStateUsing(fn ($state) => $state ?? '—'),
            ExportColumn::make('category.name')
                ->label('Category')
                ->formatStateUsing(fn ($state) => $state ?? '—'),
            ExportColumn::make('current_quantity')
                ->label('Quantity')
                ->formatStateUsing(fn ($state) => number_format((float) $state, 3)),
            ExportColumn::make('last_cost')
                ->label('Cost / Item')
                ->formatStateUsing(fn ($state) => 'RM '.number_format((float) $state, 2)),
            ExportColumn::make('item_value')
                ->label('Item Value')
                ->state(fn (Inventory $record) => $record->current_quantity * ($record->last_cost ?? 0))
                ->formatStateUsing(fn ($state) => 'RM '.number_format((float) $state, 2)),
            ExportColumn::make('selling_price')
                ->label('Selling Price')
                ->formatStateUsing(fn ($state) => 'RM '.number_format((float) $state, 2)),
        ];
    }

    public function getFileName(Export $export): string
    {
        return "inventory-list-{$export->getKey()}-{$export->created_at->format('Ymd-His')}";
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your inventory export has completed and '.number_format($export->successful_rows).' '.str('row')->plural($export->successful_rows).' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.number_format($failedRowsCount).' '.str('row')->plural($failedRowsCount).' failed to export.';
        }

        return $body;
    }
}
