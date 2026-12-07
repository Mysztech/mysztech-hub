<?php

namespace App\Filament\Customer\Widgets;

use App\Enums\ReceiptStatusEnum;
use App\Models\Receipt;
use App\Support\HourWindow;
use Carbon\Carbon;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ReceiptsStats extends BaseWidget
{
    use InteractsWithPageFilters;

    protected function getColumns(): int
    {
        return 3; // 4 is the max
    }

    private function getTrendValue($lastValue, $currentValue)
    {
        // Calculate the difference
        $difference = $currentValue - $lastValue;
        $difference = round($difference, 2);

        if ($difference > 0) {
            return [
                'trend' => 'RM '.number_format($difference, 2).' increase',
                'trendIcon' => 'heroicon-m-arrow-trending-up',
            ];
        } elseif ($difference < 0) {
            return [
                'trend' => 'RM '.number_format(abs($difference), 2).' decrease',
                'trendIcon' => 'heroicon-m-arrow-trending-down',
            ];
        } else {
            return [
                'trend' => 'No change',
                'trendIcon' => null,
            ];
        }
    }

    private function getTrendChart($sumField, $receiptStatus)
    {
        $year = $this->pageFilters['filterYear'] ?? Carbon::now()->year;
        $trend = [];
        for ($month = 1; $month <= 12; $month++) {
            $startOfMonth = now()->setYear((int) $year)->setMonth($month)->startOfMonth();
            $endOfMonth = now()->setYear((int) $year)->setMonth($month)->endOfMonth();

            $trend[$month] = Receipt::whereYear('created_at', $year)
                ->whereIn('receipt_status', $receiptStatus)
                ->when($this->pageFilters['filterPaymentType'] ?? null, fn ($query, $type) => $query->where('payment_type', $type))
                ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                ->sum($sumField);
        }

        return $trend;
    }

    private function getData($sumField, $receiptStatus = null)
    {
        if ($receiptStatus == null) {
            // Cast to string: receipt_status is varchar on Postgres.
            $receiptStatus = [(string) ReceiptStatusEnum::Normal()->value];
        }

        $year = $this->pageFilters['filterYear'] ?? Carbon::now()->year;

        $query = Receipt::query();
        if (isset($this->pageFilters['filterPeriod']) && $this->pageFilters['filterPeriod'] != $year) {
            // Handle when filterPeriod is an array (from DateRangePicker)
            if (is_array($this->pageFilters['filterPeriod']) && isset($this->pageFilters['filterPeriod']['start']) && isset($this->pageFilters['filterPeriod']['end'])) {
                $periodStart = $this->pageFilters['filterPeriod']['start'];
                $periodEnd = $this->pageFilters['filterPeriod']['end'];
            } else {
                // Handle when filterPeriod is a string (legacy format)
                $period = explode(' - ', $this->pageFilters['filterPeriod']);
                $periodStart = str_replace('/', '-', $period[0]);
                $periodEnd = str_replace('/', '-', $period[1]);
            }

            $windowStart = Carbon::parse($periodStart);
            $windowEnd = Carbon::parse($periodEnd);
        } else {
            $windowStart = Carbon::createFromDate((int) $year, 1, 1);
            $windowEnd = Carbon::createFromDate((int) $year, 12, 31);
        }

        $query = HourWindow::apply(
            $query,
            'created_at',
            $windowStart,
            $windowEnd,
            $this->pageFilters['filterFromHour'] ?? null,
            $this->pageFilters['filterToHour'] ?? null,
        );

        if (isset($this->pageFilters['filterOutlet']) && count($this->pageFilters['filterOutlet']) > 0) {
            $query = $query->whereIn('outlet_id', $this->pageFilters['filterOutlet']);
        }

        if (isset($this->pageFilters['filterStaff']) && count($this->pageFilters['filterStaff']) > 0) {
            $query = $query->whereIn('staff_id', $this->pageFilters['filterStaff']);
        }

        if (isset($this->pageFilters['filterOrderOption']) && count($this->pageFilters['filterOrderOption']) > 0) {
            $query = $query->whereIn('order_option_id', $this->pageFilters['filterOrderOption']);
        }

        if (isset($this->pageFilters['filterPosDevice']) && count($this->pageFilters['filterPosDevice']) > 0) {
            $query = $query->whereIn('pos_device_id', $this->pageFilters['filterPosDevice']);
        }

        if (! empty($this->pageFilters['filterPaymentType'])) {
            $query->where('payment_type', $this->pageFilters['filterPaymentType']);
        }

        $currVal = $query->whereIn('receipt_status', $receiptStatus)
            ->get()->sum($sumField);

        $prevVal = $query->whereIn('receipt_status', $receiptStatus)
            ->whereYear('created_at', (int) $year - 1)
            ->get()->sum($sumField);

        $trend = $this->getTrendValue($prevVal, $currVal);
        $trendChart = $this->getTrendChart($sumField, $receiptStatus);

        return [
            'currVal' => $currVal,
            'prevVal' => $prevVal,
            ...$trend,
            'trendChart' => $trendChart,
        ];
    }

    protected function getStats(): array
    {

        // Cast to string: receipt_status is varchar on Postgres.
        $normalStatus = (string) ReceiptStatusEnum::Normal()->value;
        $refundedStatus = (string) ReceiptStatusEnum::Refunded()->value;

        $grossSale = $this->getData('payable_amount');
        $allReceipts = $this->getData('payable_amount', [$normalStatus, $refundedStatus]);
        $refunds = $this->getData('payable_amount', [$refundedStatus]);

        return [
            Stat::make('All Receipts', 'RM '.number_format($allReceipts['currVal'], 2))
                ->chart($allReceipts['trendChart'])
                ->descriptionIcon($allReceipts['trendIcon'])
                ->description($allReceipts['trend'])
                ->color('warning'),
            Stat::make('Sales', 'RM '.number_format($grossSale['currVal'], 2))
                ->chart($grossSale['trendChart'])
                ->descriptionIcon($grossSale['trendIcon'])
                ->description($grossSale['trend'])
                ->color('info'),
            Stat::make('Refunds', 'RM '.number_format($refunds['currVal'], 2))
                ->chart($refunds['trendChart'])
                ->description($refunds['trend'])
                ->descriptionIcon($refunds['trendIcon'])
                ->color('danger'),
        ];
    }
}
