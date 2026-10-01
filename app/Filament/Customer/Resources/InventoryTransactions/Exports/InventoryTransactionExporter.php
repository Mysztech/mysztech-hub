<?php

namespace App\Filament\Customer\Resources\InventoryTransactions\Exports;

use App\Enums\TransactionTypeEnum;
use App\Models\InventoryTransaction;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;

class InventoryTransactionExporter extends Exporter
{
    protected static ?string $model = InventoryTransaction::class;

    /**
     * The Inventory History list's filters (transaction type, reason, outlet, supplier, employee and
     * date range), newest first. A filter left empty does not narrow the report.
     *
     * @param  array<string, mixed>|null  $filterData
     */
    public static function queryForFilters(Builder $query, ?array $filterData): Builder
    {
        $filterData ??= [];

        return $query
            // The "type" option keys are numeric strings ('1'/'2'/'3'); Livewire's form state
            // serializes numeric-looking select values as integers, and inventory_transactions.type
            // is a Postgres varchar, so an uncast int here throws "operator does not exist:
            // character varying = integer" (mirrors the ReceiptStatusEnum string-cast pattern).
            ->when(filled($filterData['type'] ?? null), fn (Builder $query) => $query->where('type', (string) $filterData['type']))
            ->when(filled($filterData['reason'] ?? null), fn (Builder $query) => $query->where('reason', $filterData['reason']))
            ->when(filled($filterData['outlet_ids'] ?? null), fn (Builder $query) => $query->whereIn('outlet_id', $filterData['outlet_ids']))
            ->when(filled($filterData['supplier_ids'] ?? null), fn (Builder $query) => $query->whereIn('supplier_id', $filterData['supplier_ids']))
            ->when(filled($filterData['performed_by_ids'] ?? null), fn (Builder $query) => $query->whereIn('performed_by_id', $filterData['performed_by_ids']))
            ->when(filled($filterData['performed_from'] ?? null), fn (Builder $query) => $query->whereDate('performed_at', '>=', $filterData['performed_from']))
            ->when(filled($filterData['performed_until'] ?? null), fn (Builder $query) => $query->whereDate('performed_at', '<=', $filterData['performed_until']))
            ->orderByDesc('performed_at');
    }

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('performed_at')
                ->label('Date')
                ->formatStateUsing(fn($state) => $state?->format('M d, Y H:i A')),
            ExportColumn::make('inventory.name')
                ->label('Item')
                ->formatStateUsing(fn ($state, InventoryTransaction $record) => $record->name ?? $state),
            ExportColumn::make('inventory.barcode')
                ->label('Barcode')
                ->formatStateUsing(fn ($state) => $state ?? '—'),
            ExportColumn::make('supplier.name')
                ->label('Supplier')
                ->formatStateUsing(fn ($state) => $state ?? '—'),
            ExportColumn::make('outlet.name')
                ->label('Outlet'),
            ExportColumn::make('performedBy.user.name')
                ->label('Employee'),
            ExportColumn::make('type')
                ->label('Transaction Type')
                ->formatStateUsing(fn ($state) => $state instanceof TransactionTypeEnum
                    ? $state->label
                    : TransactionTypeEnum::from($state)->label),
            ExportColumn::make('quantity')
                ->label('Qty Before')
                ->formatStateUsing(fn ($state) => number_format((float) $state, 3)),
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
            ExportColumn::make('unit_cost')
                ->label('Unit Cost')
                ->formatStateUsing(fn ($state) => $state === null ? '' : 'RM ' . number_format((float) $state, 2)),
            ExportColumn::make('total_cost')
                ->label('Total Cost')
                ->formatStateUsing(fn ($state) => $state === null ? '' : 'RM ' . number_format((float) $state, 2)),
            ExportColumn::make('stock_after')
                ->label('After Stock')
                ->formatStateUsing(fn($state) => number_format((float) $state, 3)),
            ExportColumn::make('reason')
                ->label('Reason')
                ->formatStateUsing(fn ($state) => match ($state) {
                    'damage' => 'Damage',
                    'count' => 'Stock Count',
                    'receiving' => 'Receiving',
                    'transfer' => 'Transfer',
                    'other' => 'Other',
                    default => $state,
                }),
            ExportColumn::make('notes')
                ->label('Notes'),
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
