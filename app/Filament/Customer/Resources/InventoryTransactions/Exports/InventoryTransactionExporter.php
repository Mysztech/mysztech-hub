<?php

namespace App\Filament\Customer\Resources\InventoryTransactions\Exports;

use App\Models\InventoryTransaction;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class InventoryTransactionExporter extends Exporter
{
    protected static ?string $model = InventoryTransaction::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('performed_at')
                ->label('Date')
                ->formatStateUsing(fn($state) => $state?->format('M d, Y H:i A')),
            ExportColumn::make('inventory.name')
                ->label('Product')
                ->formatStateUsing(fn ($state, InventoryTransaction $record) => $record->name ?? $state),
            ExportColumn::make('outlet.name')
                ->label('Shop'),
            ExportColumn::make('performedBy.user.name')
                ->label('Employee'),
            ExportColumn::make('type')
                ->label('Transaction Type')
                ->formatStateUsing(function ($state, InventoryTransaction $record) {
                    $type = match ($state) {
                        'in' => 'Stock In',
                        'out' => 'Stock Out',
                        'adjustment' => 'Stock Adjustment',
                        default => ucfirst($state),
                    };

                    if ($record->reason) {
                        $reasonLabel = match ($record->reason) {
                            'damage' => 'Damage',
                            'count' => 'Stock Count',
                            'receiving' => 'Receiving',
                            'transfer' => 'Transfer',
                            'other' => 'Other',
                            default => $record->reason,
                        };

                        return "{$type}({$reasonLabel})";
                    }

                    return $type;
                }),
            ExportColumn::make('additions')
                ->label('Additions')
                ->formatStateUsing(function ($state, InventoryTransaction $record) {
                    if ($record->additions !== null) {
                        return number_format((float) $record->additions, 3);
                    }

                    return '';
                }),
            ExportColumn::make('deductions')
                ->label('Deductions')
                ->formatStateUsing(function ($state, InventoryTransaction $record) {
                    if ($record->deductions !== null) {
                        return number_format((float) $record->deductions, 3);
                    }

                    return '';
                }),
            ExportColumn::make('stock_after')
                ->label('After Stock')
                ->formatStateUsing(fn($state) => number_format((float) $state, 3)),
        ];
    }

    public function getFileName(Export $export): string
    {
        return "inventory-history-{$export->getKey()}";
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your inventory transaction export has completed and ' . number_format($export->successful_rows) . ' ' . str('row')->plural($export->successful_rows) . ' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' ' . str('row')->plural($failedRowsCount) . ' failed to export.';
        }

        return $body;
    }
}
