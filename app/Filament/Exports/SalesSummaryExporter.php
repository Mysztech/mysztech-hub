<?php

namespace App\Filament\Exports;

use App\Enums\ReceiptStatusEnum;
use App\Filament\Customer\Pages\SalesSummary;
use App\Models\Receipt;
use Carbon\Carbon;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;

class SalesSummaryExporter extends Exporter
{
    protected static ?string $model = Receipt::class;

    public static function modifyQuery(Builder $query): Builder
    {
        $filterData = session()->get(SalesSummary::getSharedFiltersSessionKey(), []);

        $year = $filterData['filterYear'] ?? Carbon::now()->year;

        $query = $query->whereNotIn('receipt_status', [
            ReceiptStatusEnum::Cancelled()->value,
            ReceiptStatusEnum::Refunded()->value,
        ]);

        if (isset($filterData['filterPeriod']) && $filterData['filterPeriod'] != $year) {
            $period = explode(' - ', $filterData['filterPeriod']);
            $periodStart = str_replace('/', '-', $period[0]);
            $periodEnd = str_replace('/', '-', $period[1]);

            $query = $query->whereBetween('created_at', [
                Carbon::parse($periodStart)->startOfDay(),
                Carbon::parse($periodEnd)->endOfDay(),
            ]);
        } else {
            $query = $query->whereYear('created_at', $year);
        }

        if (isset($filterData['filterFromHour'])) {
            $query = $query->whereTime('created_at', '>=', $filterData['filterFromHour']);
        }

        if (isset($filterData['filterToHour'])) {
            $query = $query->whereTime('created_at', '<=', $filterData['filterToHour']);
        }

        if (! empty($filterData['filterOutlet'])) {
            $query = $query->whereIn('outlet_id', $filterData['filterOutlet']);
        }

        if (! empty($filterData['filterStaff'])) {
            $query = $query->whereIn('staff_id', $filterData['filterStaff']);
        }

        if (! empty($filterData['filterOrderOption'])) {
            $query = $query->whereIn('order_option_id', $filterData['filterOrderOption']);
        }

        if (! empty($filterData['filterPosDevice'])) {
            $query = $query->whereIn('pos_device_id', $filterData['filterPosDevice']);
        }

        if (! empty($filterData['filterCustomer'])) {
            $query = $query->whereIn('customer_id', $filterData['filterCustomer']);
        }

        // Group by date to match the frontend table's "1 row per day" view
        return $query
            ->selectRaw('
                DATE(created_at)         as sale_date,
                SUM(gross_sale)          as gross_sale,
                SUM(payable_amount)      as payable_amount,
                SUM(total_discount)      as total_discount,
                SUM(adjusted_price)      as adjusted_price,
                SUM(net_sale)            as net_sale,
                SUM(total_taxes)         as total_taxes,
                SUM(cost)                as cost,
                SUM(gross_profit)        as gross_profit
            ')
            ->groupByRaw('DATE(created_at)')
            ->orderByDesc('sale_date');
    }

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('sale_date')
                ->label('Date'),
            ExportColumn::make('gross_sale')
                ->label('Gross Sale')
                ->formatStateUsing(fn ($state) => number_format((float) $state, 2)),
            ExportColumn::make('payable_amount')
                ->label('Refund')
                ->formatStateUsing(fn ($state) => number_format((float) $state, 2)),
            ExportColumn::make('total_discount')
                ->label('Discount')
                ->formatStateUsing(fn ($state) => number_format((float) $state, 2)),
            ExportColumn::make('adjusted_price')
                ->label('Adjustments')
                ->formatStateUsing(fn ($state) => number_format((float) $state, 2)),
            ExportColumn::make('net_sale')
                ->label('Net Sale')
                ->formatStateUsing(fn ($state) => number_format((float) $state, 2)),
            ExportColumn::make('total_taxes')
                ->label('Tax')
                ->formatStateUsing(fn ($state) => number_format((float) $state, 2)),
            ExportColumn::make('payable_amount')
                ->label('Payable Amount')
                ->formatStateUsing(fn ($state) => number_format((float) $state, 2)),
            ExportColumn::make('cost')
                ->label('Cost')
                ->formatStateUsing(fn ($state) => number_format((float) $state, 2)),
            ExportColumn::make('gross_profit')
                ->label('Gross Profit')
                ->formatStateUsing(fn ($state) => number_format((float) $state, 2)),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your sales summary export has completed and ' . number_format($export->successful_rows) . ' ' . str('row')->plural($export->successful_rows) . ' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' ' . str('row')->plural($failedRowsCount) . ' failed to export.';
        }

        return $body;
    }

    public function getFileName(Export $export): string
    {
        return "sales-summary-{$export->getKey()}-{$export->created_at->format('Ymd-His')}";
    }
}
