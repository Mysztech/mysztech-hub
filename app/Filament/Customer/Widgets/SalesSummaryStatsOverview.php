<?php

namespace App\Filament\Customer\Widgets;

use App\Enums\ReceiptStatusEnum;
use App\Models\Receipt;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class SalesSummaryStatsOverview extends BaseWidget
{
    use InteractsWithPageFilters;

    protected function getColumns(): int
    {
        return 3;
    }

    private function getTrendValue($prevVal, $currentValue)
    {
        if ($prevVal === null) {
            return [
                'trend' => null,
                'trendIcon' => null,
            ];
        }

        $difference = $currentValue - $prevVal;
        $difference = round($difference, 2);

        if ($difference > 0) {
            return [
                'trend' => 'RM '.number_format($difference, 2).' increase from yesterday',
                'trendIcon' => 'heroicon-m-arrow-trending-up',
            ];
        } elseif ($difference < 0) {
            return [
                'trend' => 'RM '.number_format(abs($difference), 2).' decrease from yesterday',
                'trendIcon' => 'heroicon-m-arrow-trending-down',
            ];
        } else {
            return [
                'trend' => 'No changes from yesterday',
                'trendIcon' => null,
            ];
        }
    }

    /**
     * OPTIMIZATION: Centralized filter logic to eliminate duplication
     */
    private function applyCommonFilters(Builder $query, bool $includeHourFilters = true, bool $includeDateFilters = true): Builder
    {
        $filters = $this->pageFilters ?? [];

        if ($includeDateFilters) {
            if (! empty($filters['filterPeriod'])) {
                $period = explode(' - ', $filters['filterPeriod']);
                if (count($period) >= 2) {
                    $periodStart = str_replace('/', '-', $period[0]);
                    $periodEnd = str_replace('/', '-', $period[1]);
                    $query = $query->whereBetween('created_at', [Carbon::parse($periodStart)->startOfDay(), Carbon::parse($periodEnd)->endOfDay()]);
                }
            }

            if (! empty($filters['filterYear'])) {
                $query = $query->whereYear('created_at', $filters['filterYear']);
            }
        }

        if ($includeHourFilters) {
            if (! empty($filters['filterFromHour'])) {
                $query = $query->whereTime('created_at', '>=', $filters['filterFromHour']);
            }
            if (! empty($filters['filterToHour'])) {
                $query = $query->whereTime('created_at', '<=', $filters['filterToHour']);
            }
        }

        if (! empty($filters['filterOutlet']) && is_array($filters['filterOutlet'])) {
            $query = $query->whereIn('outlet_id', $filters['filterOutlet']);
        }

        if (! empty($filters['filterStaff']) && is_array($filters['filterStaff'])) {
            $query = $query->whereIn('staff_id', $filters['filterStaff']);
        }

        if (! empty($filters['filterOrderOption']) && is_array($filters['filterOrderOption'])) {
            $query = $query->whereIn('order_option_id', $filters['filterOrderOption']);
        }

        if (! empty($filters['filterPosDevice']) && is_array($filters['filterPosDevice'])) {
            $query = $query->whereIn('pos_device_id', $filters['filterPosDevice']);
        }

        return $query;
    }

    /**
     * OPTIMIZATION: Batch all aggregations into 2-3 queries instead of 22-33 queries
     * Gets all sums at once using multiple SUM() clauses
     */
    private function getAllData()
    {
        $filters = $this->pageFilters ?? [];

        // Cast to string: receipt_status is varchar on Postgres (enum()
        // migrates to varchar + check constraint there), which has no
        // `= integer` operator.
        $cancelledStatus = (string) ReceiptStatusEnum::Cancelled()->value;
        $refundedStatus = (string) ReceiptStatusEnum::Refunded()->value;

        // Build the query for current period with all SUMs at once
        $query = Receipt::query();
        $query = $this->applyCommonFilters($query, true, true);

        // Get all normal (non-refunded/cancelled) sums in ONE query
        $normalData = (clone $query)
            ->whereNotIn('receipt_status', [
                $cancelledStatus,
                $refundedStatus,
            ])
            ->selectRaw('
                SUM(gross_sale) as gross_sale,
                SUM(total_cash_rounding) as total_cash_rounding,
                SUM(total_discount) as total_discount,
                SUM(adjusted_price) as adjusted_price,
                SUM(net_sale) as net_sale,
                SUM(payable_amount) as payable_amount,
                SUM(cost) as cost,
                SUM(gross_profit) as gross_profit
            ')
            ->first();

        // Get refunded data in ONE query
        $refundedData = (clone $query)
            ->where('receipt_status', $refundedStatus)
            ->selectRaw('
                SUM(payable_amount) as payable_amount,
                SUM(net_sale) as net_sale,
                SUM(gross_profit) as gross_profit
            ')
            ->first();

        // Check if we need yesterday's data
        $isToday = false;
        if (! empty($filters['filterPeriod'])) {
            $today = Carbon::now()->startOfDay()->format('d/m/Y - d/m/Y');
            $isToday = $today == $filters['filterPeriod'];
        }

        $yesterdayNormal = null;
        $yesterdayRefunded = null;

        if ($isToday) {
            $yesterdayQuery = Receipt::query()
                ->whereBetween('created_at', [
                    Carbon::now()->yesterday()->startOfDay(),
                    Carbon::now()->yesterday()->endOfDay(),
                ]);

            // Apply time and location filters
            if (! empty($filters['filterFromHour'])) {
                $yesterdayQuery = $yesterdayQuery->whereTime('created_at', '>=', $filters['filterFromHour']);
            }
            if (! empty($filters['filterToHour'])) {
                $yesterdayQuery = $yesterdayQuery->whereTime('created_at', '<=', $filters['filterToHour']);
            }
            if (! empty($filters['filterOutlet']) && is_array($filters['filterOutlet'])) {
                $yesterdayQuery = $yesterdayQuery->whereIn('outlet_id', $filters['filterOutlet']);
            }
            if (! empty($filters['filterStaff']) && is_array($filters['filterStaff'])) {
                $yesterdayQuery = $yesterdayQuery->whereIn('staff_id', $filters['filterStaff']);
            }
            if (! empty($filters['filterOrderOption']) && is_array($filters['filterOrderOption'])) {
                $yesterdayQuery = $yesterdayQuery->whereIn('order_option_id', $filters['filterOrderOption']);
            }
            if (! empty($filters['filterPosDevice']) && is_array($filters['filterPosDevice'])) {
                $yesterdayQuery = $yesterdayQuery->whereIn('pos_device_id', $filters['filterPosDevice']);
            }

            // Get yesterday's normal data in ONE query
            $yesterdayNormal = (clone $yesterdayQuery)
                ->whereNotIn('receipt_status', [
                    $cancelledStatus,
                    $refundedStatus,
                ])
                ->selectRaw('
                    SUM(gross_sale) as gross_sale,
                    SUM(total_cash_rounding) as total_cash_rounding,
                    SUM(total_discount) as total_discount,
                    SUM(adjusted_price) as adjusted_price,
                    SUM(net_sale) as net_sale,
                    SUM(payable_amount) as payable_amount,
                    SUM(cost) as cost,
                    SUM(gross_profit) as gross_profit
                ')
                ->first();

            // Get yesterday's refunded data in ONE query
            $yesterdayRefunded = (clone $yesterdayQuery)
                ->where('receipt_status', $refundedStatus)
                ->selectRaw('
                    SUM(payable_amount) as payable_amount,
                    SUM(net_sale) as net_sale,
                    SUM(gross_profit) as gross_profit
                ')
                ->first();
        }

        return [
            'normal' => $normalData,
            'refunded' => $refundedData,
            'yesterdayNormal' => $yesterdayNormal,
            'yesterdayRefunded' => $yesterdayRefunded,
        ];
    }

    /**
     * Helper to format stat data from batched results
     */
    private function formatStatData($field, $currentValue, $yesterdayValue, $trendChart)
    {
        $trend = $this->getTrendValue($yesterdayValue, $currentValue);

        return [
            'currVal' => $currentValue ?? 0,
            'prevVal' => $yesterdayValue,
            ...$trend,
            'trendChart' => $trendChart,
        ];
    }

    /**
     * OPTIMIZATION: Get ALL trend charts in just 2 queries (normal + refunded)
     * Instead of 11 separate queries, we batch all SUMs into 2 queries
     */
    private function getAllTrendCharts()
    {
        $filters = $this->pageFilters ?? [];

        // Cast to string: receipt_status is varchar on Postgres (enum()
        // migrates to varchar + check constraint there), which has no
        // `= integer` operator.
        $cancelledStatus = (string) ReceiptStatusEnum::Cancelled()->value;
        $refundedStatus = (string) ReceiptStatusEnum::Refunded()->value;

        // Initialize empty arrays for all fields
        $emptyTrend = fn () => [];
        $normalTrends = [
            'gross_sale' => [],
            'total_cash_rounding' => [],
            'total_discount' => [],
            'adjusted_price' => [],
            'net_sale' => [],
            'payable_amount' => [],
            'cost' => [],
            'gross_profit' => [],
        ];
        $refundedTrends = [
            'payable_amount' => [],
            'net_sale' => [],
            'gross_profit' => [],
        ];

        // Return empty trends if no filters set
        if (empty($filters['filterYear']) && empty($filters['filterPeriod'])) {
            return ['normal' => $normalTrends, 'refunded' => $refundedTrends];
        }

        // Build base select for normal receipts (all fields at once)
        $normalSelect = '
            SUM(gross_sale) as gross_sale,
            SUM(total_cash_rounding) as total_cash_rounding,
            SUM(total_discount) as total_discount,
            SUM(adjusted_price) as adjusted_price,
            SUM(net_sale) as net_sale,
            SUM(payable_amount) as payable_amount,
            SUM(cost) as cost,
            SUM(gross_profit) as gross_profit
        ';

        // Build base select for refunded receipts
        $refundedSelect = '
            SUM(payable_amount) as payable_amount,
            SUM(net_sale) as net_sale,
            SUM(gross_profit) as gross_profit
        ';

        if (! empty($filters['filterYear'])) {
            $year = $filters['filterYear'];

            // Normal receipts - ONE query for all fields
            $normalQuery = Receipt::query()
                ->whereYear('created_at', $year)
                ->whereNotIn('receipt_status', [
                    $cancelledStatus,
                    $refundedStatus,
                ])
<<<<<<< HEAD
                ->selectRaw('MONTH(created_at) as period, ' . $normalSelect);
=======
                ->selectRaw('EXTRACT(MONTH FROM created_at)::int as period, '.$normalSelect);
>>>>>>> fb140a70441cc55547783a88dd6b5fc82f59026c
            $normalQuery = $this->applyCommonFilters($normalQuery, false, false);
            $normalResults = $normalQuery->groupBy('period')->get()->keyBy('period');

            // Refunded receipts - ONE query for all fields
            $refundedQuery = Receipt::query()
                ->whereYear('created_at', $year)
<<<<<<< HEAD
                ->where('receipt_status', ReceiptStatusEnum::Refunded()->value)
                ->selectRaw('MONTH(created_at) as period, ' . $refundedSelect);
=======
                ->where('receipt_status', $refundedStatus)
                ->selectRaw('EXTRACT(MONTH FROM created_at)::int as period, '.$refundedSelect);
>>>>>>> fb140a70441cc55547783a88dd6b5fc82f59026c
            $refundedQuery = $this->applyCommonFilters($refundedQuery, false, false);
            $refundedResults = $refundedQuery->groupBy('period')->get()->keyBy('period');

            // Fill in all 12 months
            for ($month = 1; $month <= 12; $month++) {
                $normalRow = $normalResults->get($month);
                $refundedRow = $refundedResults->get($month);

                foreach (array_keys($normalTrends) as $field) {
                    $normalTrends[$field][$month] = $normalRow ? (float) ($normalRow->$field ?? 0) : 0;
                }
                foreach (array_keys($refundedTrends) as $field) {
                    $refundedTrends[$field][$month] = $refundedRow ? (float) ($refundedRow->$field ?? 0) : 0;
                }
            }
        } elseif (! empty($filters['filterPeriod'])) {
            $period = explode(' - ', $filters['filterPeriod']);
            if (count($period) < 2) {
                return ['normal' => $normalTrends, 'refunded' => $refundedTrends];
            }
            $periodStart = str_replace('/', '-', $period[0]);
            $periodEnd = str_replace('/', '-', $period[1]);

            $cStart = Carbon::parse($periodStart)->startOfDay();
            $cEnd = Carbon::parse($periodEnd)->endOfDay();

            if ($cStart->isSameDay($cEnd)) {
                // Hourly view
                $startHour = 0;
                $endHour = 23;

                if (! empty($filters['filterFromHour'])) {
                    $startHour = (int) Carbon::parse($filters['filterFromHour'])->format('H');
                }
                if (! empty($filters['filterToHour'])) {
                    $endHour = (int) Carbon::parse($filters['filterToHour'])->format('H');
                }

                // Normal receipts - ONE query
                $normalQuery = Receipt::query()
                    ->whereDate('created_at', $cStart)
                    ->whereNotIn('receipt_status', [
                        $cancelledStatus,
                        $refundedStatus,
                    ])
<<<<<<< HEAD
                    ->selectRaw('HOUR(created_at) as period, ' . $normalSelect);
=======
                    ->selectRaw('EXTRACT(HOUR FROM created_at)::int as period, '.$normalSelect);
>>>>>>> fb140a70441cc55547783a88dd6b5fc82f59026c
                $normalQuery = $this->applyCommonFilters($normalQuery, false, false);
                $normalResults = $normalQuery->groupBy('period')->get()->keyBy('period');

                // Refunded receipts - ONE query
                $refundedQuery = Receipt::query()
                    ->whereDate('created_at', $cStart)
<<<<<<< HEAD
                    ->where('receipt_status', ReceiptStatusEnum::Refunded()->value)
                    ->selectRaw('HOUR(created_at) as period, ' . $refundedSelect);
=======
                    ->where('receipt_status', $refundedStatus)
                    ->selectRaw('EXTRACT(HOUR FROM created_at)::int as period, '.$refundedSelect);
>>>>>>> fb140a70441cc55547783a88dd6b5fc82f59026c
                $refundedQuery = $this->applyCommonFilters($refundedQuery, false, false);
                $refundedResults = $refundedQuery->groupBy('period')->get()->keyBy('period');

                // Fill in hours
                for ($hour = $startHour; $hour <= $endHour; $hour++) {
                    $normalRow = $normalResults->get($hour);
                    $refundedRow = $refundedResults->get($hour);

                    foreach (array_keys($normalTrends) as $field) {
                        $normalTrends[$field][] = $normalRow ? (float) ($normalRow->$field ?? 0) : 0;
                    }
                    foreach (array_keys($refundedTrends) as $field) {
                        $refundedTrends[$field][] = $refundedRow ? (float) ($refundedRow->$field ?? 0) : 0;
                    }
                }
            } else {
                // Daily view
                // Normal receipts - ONE query
                $normalQuery = Receipt::query()
                    ->whereBetween('created_at', [$cStart, $cEnd])
                    ->whereNotIn('receipt_status', [
                        $cancelledStatus,
                        $refundedStatus,
                    ])
                    ->selectRaw('DATE(created_at) as period, '.$normalSelect);
                $normalQuery = $this->applyCommonFilters($normalQuery, false, false);
                $normalResults = $normalQuery->groupBy('period')->get()->keyBy('period');

                // Refunded receipts - ONE query
                $refundedQuery = Receipt::query()
                    ->whereBetween('created_at', [$cStart, $cEnd])
                    ->where('receipt_status', $refundedStatus)
                    ->selectRaw('DATE(created_at) as period, '.$refundedSelect);
                $refundedQuery = $this->applyCommonFilters($refundedQuery, false, false);
                $refundedResults = $refundedQuery->groupBy('period')->get()->keyBy('period');

                // Fill in all dates in range
                $dates = CarbonPeriod::create($periodStart, $periodEnd);
                foreach ($dates as $date) {
                    $dateKey = $date->format('Y-m-d');
                    $normalRow = $normalResults->get($dateKey);
                    $refundedRow = $refundedResults->get($dateKey);

                    foreach (array_keys($normalTrends) as $field) {
                        $normalTrends[$field][] = $normalRow ? (float) ($normalRow->$field ?? 0) : 0;
                    }
                    foreach (array_keys($refundedTrends) as $field) {
                        $refundedTrends[$field][] = $refundedRow ? (float) ($refundedRow->$field ?? 0) : 0;
                    }
                }
            }
        }

        return ['normal' => $normalTrends, 'refunded' => $refundedTrends];
    }

    protected function getStats(): array
    {
        // OPTIMIZATION: Get all data in 2-4 queries instead of 22-33 queries
        $data = $this->getAllData();

        $normal = $data['normal'];
        $refunded = $data['refunded'];
        $yesterdayNormal = $data['yesterdayNormal'];
        $yesterdayRefunded = $data['yesterdayRefunded'];

        // OPTIMIZATION: Get ALL trend charts in just 2 queries (normal + refunded)
        $trendCharts = $this->getAllTrendCharts();
        $normalTrends = $trendCharts['normal'];
        $refundedTrends = $trendCharts['refunded'];

        // Format individual stats using batched trend data
        $grossSale = $this->formatStatData(
            'gross_sale',
            $normal->gross_sale ?? 0,
            $yesterdayNormal->gross_sale ?? null,
            array_values($normalTrends['gross_sale'])
        );

        $refunds = $this->formatStatData(
            'payable_amount',
            $refunded->payable_amount ?? 0,
            $yesterdayRefunded->payable_amount ?? null,
            array_values($refundedTrends['payable_amount'])
        );

        $rounding = $this->formatStatData(
            'total_cash_rounding',
            $normal->total_cash_rounding ?? 0,
            $yesterdayNormal->total_cash_rounding ?? null,
            array_values($normalTrends['total_cash_rounding'])
        );

        $totalDiscount = $this->formatStatData(
            'total_discount',
            $normal->total_discount ?? 0,
            $yesterdayNormal->total_discount ?? null,
            array_values($normalTrends['total_discount'])
        );

        $adjustments = $this->formatStatData(
            'adjusted_price',
            $normal->adjusted_price ?? 0,
            $yesterdayNormal->adjusted_price ?? null,
            array_values($normalTrends['adjusted_price'])
        );

        // Calculate net sale (normal - refunded)
        $netSaleCurr = ($normal->net_sale ?? 0) - ($refunded->net_sale ?? 0);
        $netSalePrev = null;
        if ($yesterdayNormal !== null) {
            $netSalePrev = ($yesterdayNormal->net_sale ?? 0) - ($yesterdayRefunded->net_sale ?? 0);
        }
        $netSaleNormalTrend = array_values($normalTrends['net_sale']);
        $netSaleRefundedTrend = array_values($refundedTrends['net_sale']);
        $netSaleTrendChart = array_map(function ($normalVal, $refundedVal) {
            return $normalVal - $refundedVal;
        }, $netSaleNormalTrend, $netSaleRefundedTrend);

        $netSale = $this->formatStatData('net_sale', $netSaleCurr, $netSalePrev, $netSaleTrendChart);

        $totalCollected = $this->formatStatData(
            'payable_amount',
            $normal->payable_amount ?? 0,
            $yesterdayNormal->payable_amount ?? null,
            array_values($normalTrends['payable_amount'])
        );

        $totalCost = $this->formatStatData(
            'cost',
            $normal->cost ?? 0,
            $yesterdayNormal->cost ?? null,
            array_values($normalTrends['cost'])
        );

        // Calculate gross profit (normal - refunded)
        $grossProfitCurr = ($normal->gross_profit ?? 0) - ($refunded->gross_profit ?? 0);
        $grossProfitPrev = null;
        if ($yesterdayNormal !== null) {
            $grossProfitPrev = ($yesterdayNormal->gross_profit ?? 0) - ($yesterdayRefunded->gross_profit ?? 0);
        }
        $grossProfitNormalTrend = array_values($normalTrends['gross_profit']);
        $grossProfitRefundedTrend = array_values($refundedTrends['gross_profit']);
        $grossProfitTrendChart = array_map(function ($normalVal, $refundedVal) {
            return $normalVal - $refundedVal;
        }, $grossProfitNormalTrend, $grossProfitRefundedTrend);

        $grossProfit = $this->formatStatData('gross_profit', $grossProfitCurr, $grossProfitPrev, $grossProfitTrendChart);

        return [
            // 1. Gross Sales (Total sales before deduction)
            Stat::make('Gross Sales', 'RM '.number_format($grossSale['currVal'], 2))
                ->chart($grossSale['trendChart'])
                ->descriptionIcon($grossSale['trendIcon'])
                ->description($grossSale['trend'])
                ->color('info')
                ->extraAttributes([
                    'class' => 'cursor-pointer hover:opacity-75 transition-opacity',
                    'wire:click' => "\$dispatch('changeFilter', { filter: 'gross_sales' })",
                ]),
            // 3. Discounts
            Stat::make('Discounts', 'RM '.number_format($totalDiscount['currVal'], 2))
                ->chart($totalDiscount['trendChart'])
                ->descriptionIcon($totalDiscount['trendIcon'])
                ->description($totalDiscount['trend'])
                ->color('warning')
                ->extraAttributes([
                    'class' => 'cursor-pointer hover:opacity-75 transition-opacity',
                    'wire:click' => "\$dispatch('changeFilter', { filter: 'discounts' })",
                ]),

            // 4. Adjustments
            Stat::make('Adjustments', 'RM '.number_format($adjustments['currVal'], 2))
                ->descriptionIcon($adjustments['trendIcon'])
                ->description($adjustments['trend'])
                ->chart($adjustments['trendChart'])
                ->color('warning')
                ->extraAttributes([
                    'class' => 'cursor-pointer hover:opacity-75 transition-opacity',
                    'wire:click' => "\$dispatch('changeFilter', { filter: 'adjustments' })",
                ]),

            // 2. Refunds
            Stat::make('Refunds', 'RM '.number_format($refunds['currVal'], 2))
                ->chart($refunds['trendChart'])
                ->description($refunds['trend'])
                ->descriptionIcon($refunds['trendIcon'])
                ->color('danger')
                ->extraAttributes([
                    'class' => 'cursor-pointer hover:opacity-75 transition-opacity',
                    'wire:click' => "\$dispatch('changeFilter', { filter: 'refunds' })",
                ]),
            // Rounding
            Stat::make('Rounding', 'RM '.number_format($rounding['currVal'], 2))
                ->chart($rounding['trendChart'])
                ->description($rounding['trend'])
                ->descriptionIcon($rounding['trendIcon'])
                ->color('gray')
                ->extraAttributes([
                    'class' => 'cursor-pointer hover:opacity-75 transition-opacity',
                    'wire:click' => "\$dispatch('changeFilter', { filter: 'rounding' })",
                ]),
            // 5. Net Sales (After discounts, refunds & adjustment)
            Stat::make('Net Sales', 'RM '.number_format($netSale['currVal'], 2))
                ->descriptionIcon($netSale['trendIcon'])
                ->description($netSale['trend'])
                ->chart($netSale['trendChart'])
                ->color('success')
                ->extraAttributes([
                    'class' => 'cursor-pointer hover:opacity-75 transition-opacity',
                    'wire:click' => "\$dispatch('changeFilter', { filter: 'net_sales' })",
                ]),
            // 6. Total Collected (Total amount received from customers)
            Stat::make('Total Collected', 'RM '.number_format($totalCollected['currVal'], 2))
                ->descriptionIcon($totalCollected['trendIcon'])
                ->description($totalCollected['trend'])
                ->chart($totalCollected['trendChart'])
                ->color('primary')
                ->extraAttributes([
                    'class' => 'cursor-pointer hover:opacity-75 transition-opacity',
                    'wire:click' => "\$dispatch('changeFilter', { filter: 'total_collected' })",
                ]),
            // 7. Total Cost (Cost of goods sold - COGS)
            Stat::make('Total Cost', 'RM '.number_format($totalCost['currVal'], 2))
                ->descriptionIcon($totalCost['trendIcon'])
                ->description($totalCost['trend'])
                ->chart($totalCost['trendChart'])
                ->color('danger')
                ->extraAttributes([
                    'class' => 'cursor-pointer hover:opacity-75 transition-opacity',
                    'wire:click' => "\$dispatch('changeFilter', { filter: 'total_cost' })",
                ]),
            // 8. Gross Profit (Profit before expenses)
            Stat::make('Gross Profit', 'RM '.number_format($grossProfit['currVal'], 2))
                ->descriptionIcon($grossProfit['trendIcon'])
                ->description($grossProfit['trend'])
                ->chart($grossProfit['trendChart'])
                ->color('cyan')
                ->extraAttributes([
                    'class' => 'cursor-pointer hover:opacity-75 transition-opacity',
                    'wire:click' => "\$dispatch('changeFilter', { filter: 'gross_profit' })",
                ]),
        ];
    }
}
