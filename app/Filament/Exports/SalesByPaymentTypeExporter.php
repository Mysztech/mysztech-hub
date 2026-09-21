<?php

namespace App\Filament\Exports;

use App\Filament\Customer\Widgets\SalesByPaymentTypeTable;
use App\Models\PaymentType;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Collection;

class SalesByPaymentTypeExporter extends Exporter
{
    protected static ?string $model = PaymentType::class;

    /**
     * The page does not show a table query: it works its rows out from the receipts, so the export
     * is given those same rows (see DataExportWriter) rather than a query to page through.
     *
     * @param  array<string, mixed>  $options  `filterData` is the page's filters
     * @return Collection<int, PaymentType>
     */
    public static function reportRecords(array $options): Collection
    {
        return collect(SalesByPaymentTypeTable::generateQuery($options['filterData'] ?? []))
            ->map(fn (array $row): PaymentType => (new PaymentType)->forceFill($row));
    }

    public static function getColumns(): array
    {
        $money = fn ($state): string => number_format((float) ($state ?? 0), 2, '.', '');

        return [
            ExportColumn::make('name')
                ->label('Payment type'),

            ExportColumn::make('payment_transactions')
                ->default(0)
                ->label('Payment transactions'),

            ExportColumn::make('payment_amount')
                ->formatStateUsing($money)
                ->label('Payment amount'),

            ExportColumn::make('refund_transactions')
                ->default(0)
                ->label('Refund transactions'),

            ExportColumn::make('refund_amount')
                ->formatStateUsing($money)
                ->label('Refund amount'),

            ExportColumn::make('net_amount')
                ->formatStateUsing($money)
                ->label('Net amount'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your sales by payment type export has completed and '.number_format($export->successful_rows).' '.str('row')->plural($export->successful_rows).' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.number_format($failedRowsCount).' '.str('row')->plural($failedRowsCount).' failed to export.';
        }

        return $body;
    }

    public function getFileName(Export $export): string
    {
        return "sales-by-payment-type-{$export->getKey()}-{$export->created_at->format('Ymd-His')}";
    }
}
