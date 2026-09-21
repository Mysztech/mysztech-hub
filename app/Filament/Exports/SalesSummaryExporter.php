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

    /**
     * @var array<string, array<string, float>>|null
     */
    protected ?array $dailyTotals = null;

    protected static function applyFilters(Builder $query, array $filterData): Builder
    {
        $year = $filterData['filterYear'] ?? Carbon::now()->year;

        // Cast to string: receipt_status is varchar on Postgres (enum()
        // migrates to varchar + check constraint there), which has no
        // `= integer` operator.
        $query = $query->whereNotIn('receipt_status', [
            (string) ReceiptStatusEnum::Cancelled()->value,
            (string) ReceiptStatusEnum::Refunded()->value,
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

        return $query;
    }

    protected function getDailyTotals(): array
    {
        if ($this->dailyTotals !== null) {
            return $this->dailyTotals;
        }

        // Passed in with the export's options: this runs in a queue worker, which has no session.
        $filterData = $this->options['filterData'] ?? session()->get(SalesSummary::getSharedFiltersSessionKey(), []);

        $rows = static::applyFilters(Receipt::query(), $filterData)
            ->selectRaw('DATE(created_at) as summary_date')
            ->selectRaw('SUM(gross_sale) as gross_sale')
            ->selectRaw('SUM(payable_amount) as payable_amount')
            ->selectRaw('SUM(total_discount) as total_discount')
            ->selectRaw('SUM(adjusted_price) as adjusted_price')
            ->selectRaw('SUM(net_sale) as net_sale')
            ->selectRaw('SUM(total_taxes) as total_taxes')
            ->selectRaw('SUM(cost) as cost')
            ->selectRaw('SUM(gross_profit) as gross_profit')
            ->groupByRaw('DATE(created_at)')
            ->get();

        $this->dailyTotals = $rows
            ->mapWithKeys(function ($row) {
                $date = Carbon::parse($row->summary_date)->toDateString();

                return [
                    $date => [
                        'gross_sale' => (float) $row->gross_sale,
                        'payable_amount' => (float) $row->payable_amount,
                        'total_discount' => (float) $row->total_discount,
                        'adjusted_price' => (float) $row->adjusted_price,
                        'net_sale' => (float) $row->net_sale,
                        'total_taxes' => (float) $row->total_taxes,
                        'cost' => (float) $row->cost,
                        'gross_profit' => (float) $row->gross_profit,
                    ],
                ];
            })
            ->toArray();

        return $this->dailyTotals;
    }

    protected function getDailyTotalForRecord(Receipt $record, string $field): float
    {
        $date = Carbon::parse($record->created_at)->toDateString();

        return (float) ($this->getDailyTotals()[$date][$field] ?? 0);
    }

    public static function modifyQuery(Builder $query): Builder
    {
        return static::queryForFilters($query, session()->get(SalesSummary::getSharedFiltersSessionKey(), []));
    }

    /**
     * @param  array<string, mixed>|null  $filterData  the dashboard filters, from the page's session or the Create Report form
     */
    public static function queryForFilters(Builder $query, ?array $filterData): Builder
    {
        $filterData ??= [];

        $query = static::applyFilters($query, $filterData);

        $perDayMinIdQuery = static::applyFilters(Receipt::query(), $filterData)
            ->selectRaw('MIN(id)')
            ->groupByRaw('DATE(created_at)');

        return $query
            ->whereIn('id', $perDayMinIdQuery)
            ->orderBy('created_at');
    }

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('created_at')
                ->label('Date')
                ->formatStateUsing(function ($state) {
                    if ($state instanceof \DateTimeInterface) {
                        return $state->format('Y-m-d');
                    }

                    return $state ? Carbon::parse($state)->format('Y-m-d') : null;
                }),
            ExportColumn::make('gross_sale')
                ->label('Gross Sale')
                ->formatStateUsing(fn ($state, Receipt $record, SalesSummaryExporter $exporter) => number_format($exporter->getDailyTotalForRecord($record, 'gross_sale'), 2)),
            ExportColumn::make('payable_amount')
                ->label('Payable Amount')
                ->formatStateUsing(fn ($state, Receipt $record, SalesSummaryExporter $exporter) => number_format($exporter->getDailyTotalForRecord($record, 'payable_amount'), 2)),
            ExportColumn::make('total_discount')
                ->label('Discount')
                ->formatStateUsing(fn ($state, Receipt $record, SalesSummaryExporter $exporter) => number_format($exporter->getDailyTotalForRecord($record, 'total_discount'), 2)),
            ExportColumn::make('adjusted_price')
                ->label('Adjustments')
                ->formatStateUsing(fn ($state, Receipt $record, SalesSummaryExporter $exporter) => number_format($exporter->getDailyTotalForRecord($record, 'adjusted_price'), 2)),
            ExportColumn::make('net_sale')
                ->label('Net Sale')
                ->formatStateUsing(fn ($state, Receipt $record, SalesSummaryExporter $exporter) => number_format($exporter->getDailyTotalForRecord($record, 'net_sale'), 2)),
            ExportColumn::make('total_taxes')
                ->label('Tax')
                ->formatStateUsing(fn ($state, Receipt $record, SalesSummaryExporter $exporter) => number_format($exporter->getDailyTotalForRecord($record, 'total_taxes'), 2)),
            ExportColumn::make('payable_amount')
                ->label('Payable Amount')
                ->formatStateUsing(fn ($state, Receipt $record, SalesSummaryExporter $exporter) => number_format($exporter->getDailyTotalForRecord($record, 'payable_amount'), 2)),
            ExportColumn::make('cost')
                ->label('Cost')
                ->formatStateUsing(fn ($state, Receipt $record, SalesSummaryExporter $exporter) => number_format($exporter->getDailyTotalForRecord($record, 'cost'), 2)),
            ExportColumn::make('gross_profit')
                ->label('Gross Profit')
                ->formatStateUsing(fn ($state, Receipt $record, SalesSummaryExporter $exporter) => number_format($exporter->getDailyTotalForRecord($record, 'gross_profit'), 2)),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your sales summary export has completed and '.number_format($export->successful_rows).' '.str('row')->plural($export->successful_rows).' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.number_format($failedRowsCount).' '.str('row')->plural($failedRowsCount).' failed to export.';
        }

        return $body;
    }

    public function getFileName(Export $export): string
    {
        return "sales-summary-{$export->getKey()}-{$export->created_at->format('Ymd-His')}";
    }
}
