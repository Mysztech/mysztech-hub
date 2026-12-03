<?php

namespace App\Filament\Exports;

use App\Enums\CashManagementTypeEnum;
use App\Filament\Customer\Widgets\ShiftsListTable;
use App\Models\Shift;
use Carbon\Carbon;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;

class ShiftExporter extends Exporter
{
    protected static ?string $model = Shift::class;

    /**
     * @param  array<string, mixed>|null  $filterData  the dashboard filters chosen in the Create New Report form
     */
    public static function queryForFilters(Builder $query, ?array $filterData): Builder
    {
        return ShiftsListTable::generateQuery($filterData);
    }

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('outlet.name')
                ->label('Outlet'),

            ExportColumn::make('posDevice.name')
                ->label('POS'),

            ExportColumn::make('openedBy.user.name')
                ->label('Opened By'),

            ExportColumn::make('created_at')
                ->formatStateUsing(fn ($state) => Carbon::parse($state)->format('d/m/Y H:i A'))
                ->label('Opening Time'),

            ExportColumn::make('closed_at')
                ->formatStateUsing(fn ($state) => Carbon::parse($state)->format('d/m/Y H:i A'))
                ->label('Closing Time'),

            ExportColumn::make('closedBy.user.name')
                ->label('Closed By'),

            ExportColumn::make('starting_cash')
                ->label('Starting Cash'),

            ExportColumn::make('cash_payments')
                ->label('Cash Payments'),

            ExportColumn::make('cash_refunds')
                ->label('Cash Refunds'),

            ExportColumn::make('paid_in_sum_amount')
                ->sum(
                    [
                        'cashManagements' => function ($query) {
                            // Cast to string: cash_managements.type is varchar on Postgres.
                            return $query->whereNull('cancelled_at')->where('type', (string) CashManagementTypeEnum::PayIn()->value);
                        },
                    ],
                    'amount'
                )
                ->label('Paid In')->default(0),

            ExportColumn::make('paid_out_sum_amount')
                ->sum(
                    [
                        'cashManagements' => function ($query) {
                            // Cast to string: cash_managements.type is varchar on Postgres.
                            return $query->whereNull('cancelled_at')->where('type', (string) CashManagementTypeEnum::PayOut()->value);
                        },
                    ],
                    'amount'
                )
                ->label('Paid Out')->default(0),

            ExportColumn::make('safe_drop_sum_amount')
                ->sum([
                    'cashManagements' => fn ($query) => $query->whereNull('cancelled_at')->where('type', (string) CashManagementTypeEnum::SafeDrop()->value),
                ], 'amount')
                ->label('Safe Drop')->default(0),

            ExportColumn::make('expected_cash')
                ->label('Expected Cash Amount'),

            ExportColumn::make('actual_cash')
                ->label('Actual Cash Amount'),

            ExportColumn::make('short_cash')
                ->label('Difference'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your shift export has completed and '.number_format($export->successful_rows).' '.str('row')->plural($export->successful_rows).' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.number_format($failedRowsCount).' '.str('row')->plural($failedRowsCount).' failed to export.';
        }

        return $body;
    }
}
