<?php

namespace App\Filament\Exports;

use App\Filament\Customer\Pages\SalesByPaymentType;
use App\Filament\Customer\Widgets\SalesByPaymentTypeTable;
use App\Helper;
use App\Models\Item;
use App\Models\PaymentType;
use App\Services\ExportQueryService;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;

class SalesByPaymentTypeExporter extends Exporter
{
    protected static ?string $model = PaymentType::class;

    public function getRecords(): \Illuminate\Support\Collection
    {
        $filterData = session()->get(SalesByPaymentType::getSharedFiltersSessionKey());
        return SalesByPaymentTypeTable::generateQuery($filterData);
    }

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('name')
                ->label('Payment type'),

            ExportColumn::make('payment_transactions')
                ->default(0)
                ->label('Payment transactions'),

            ExportColumn::make('payment_amount')
                ->default(0)
                ->label('Payment amount'),

            ExportColumn::make('refund_transactions')
                ->default(0)
                ->label('Refund transactions'),

            ExportColumn::make('refund_amount')
                ->default(0)
                ->label('Refund amount'),

            ExportColumn::make('net_amount')
                ->default(0)
                ->label('Net amount'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your sales by payment type export has completed and ' . number_format($export->successful_rows) . ' ' . str('row')->plural($export->successful_rows) . ' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' ' . str('row')->plural($failedRowsCount) . ' failed to export.';
        }

        return $body;
    }
}
