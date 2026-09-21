<?php

namespace App\Filament\Exports;

use App\Enums\ReceiptStatusEnum;
use App\Filament\Customer\Pages\Receipts;
use App\Filament\Customer\Widgets\ReceiptsListTable;
use App\Models\Receipt;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;

class ReceiptExporter extends Exporter
{
    protected static ?string $model = Receipt::class;

    public static function modifyQuery(Builder $query): Builder
    {
        return static::queryForFilters($query, session()->get(Receipts::getSharedFiltersSessionKey()));
    }

    /**
     * @param  array<string, mixed>|null  $filterData  the dashboard filters, from the page's session or the Create Report form
     */
    public static function queryForFilters(Builder $query, ?array $filterData): Builder
    {
        return ReceiptsListTable::generateQuery($filterData);
    }

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('created_at')
                ->label('Date'),
            ExportColumn::make('show_uuid')
                ->label('Receipt no.'),
            ExportColumn::make('receipt_status')
                ->label('Receipt type')
                ->formatStateUsing(fn($state) => ReceiptStatusEnum::from($state)->label),
            ExportColumn::make('gross_sale')
                ->label('Gross sales'),
            ExportColumn::make('total_discount')
                ->label('Discounts'),
            ExportColumn::make('net_sale')
                ->label('Net sales'),
            ExportColumn::make('tax')
                ->label('Taxes'),
            ExportColumn::make('total_collected')
                ->label('Total collected'),
            ExportColumn::make('cost')
                ->label('Cost of goods'),
            ExportColumn::make('gross_profit')
                ->label('Gross profit'),
            ExportColumn::make('payment_type')
                ->label('Payment type'),
            ExportColumn::make('order_option')
                ->label('Order option'),
            ExportColumn::make('remarks')
                ->label('Remarks'),
            ExportColumn::make('pos_device_name')
                ->label('POS'),
            ExportColumn::make('outlet.name')
                ->label('Outlet'),
            ExportColumn::make('staff.user.name')
                ->label('Staff'),
            ExportColumn::make('customer_name')
                ->label('Customer name'),

        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your receipt export has completed and ' . number_format($export->successful_rows) . ' ' . str('row')->plural($export->successful_rows) . ' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' ' . str('row')->plural($failedRowsCount) . ' failed to export.';
        }

        return $body;
    }

    public function getFileName(Export $export): string
    {
        return "receipt-list-{$export->getKey()}-{$export->created_at->format('d-m-Y-H-i')}";
    }
}
