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
                'trend' => 'RM ' . number_format($difference, 2) . ' increase from yesterday',
                'trendIcon' => 'heroicon-m-arrow-trending-up',
            ];
        } elseif ($difference < 0) {
            return [
                'trend' => 'RM ' . number_format(abs($difference), 2) . ' decrease from yesterday',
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
            if (!empty($filters['filterPeriod'])) {
                $period = explode(' - ', $filters['filterPeriod']);
                if (count($period) >= 2) {
                    $periodStart = str_replace('/', '-', $period[0]);
                    $periodEnd = str_replace('/', '-', $period[1]);
                    $query = $query->whereBetween('created_at', [Carbon::parse($periodStart)->startOfDay(), Carbon::parse($periodEnd)->endOfDay()]);
                }
            }

            if (!empty($filters['filterYear'])) {
                $query = $query->whereYear('created_at', $filters['filterYear']);
            }
        }

        if ($includeHourFilters) {
            if (!empty($filters['filterFromHour'])) {
                $query = $query->whereTime('created_at', '>=', $filters['filterFromHour']);
            }
            if (!empty($filters['filterToHour'])) {
                $query = $query->whereTime('created_at', '<=', $filters['filterToHour']);
            }
        }

        if (!empty($filters['filterOutlet']) && is_array($filters['filterOutlet'])) {
            $query = $query->whereIn('outlet_id', $filters['filterOutlet']);
        }

        if (!empty($filters['filterStaff']) && is_array($filters['filterStaff'])) {
            $query = $query->whereIn('staff_id', $filters['filterStaff']);
        }

        if (!empty($filters['filterOrderOption']) && is_array($filters['filterOrderOption'])) {
            $query = $query->whereIn('order_option_id', $filters['filterOrderOption']);
        }

        if (!empty($filters['filterPosDevice']) && is_array($filters['filterPosDevice'])) {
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

        // Build the query for current period with all SUMs at once
        $query = Receipt::query();
        $query = $this->applyCommonFilters($query, true, true);

        // Get all normal (non-refunded/cancelled) sums in ONE query
        $normalData = (clone $query)
            ->whereNotIn('receipt_status', [
                ReceiptStatusEnum::Cancelled()->value,
                ReceiptStatusEnum::Refunded()->value,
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
            ->where('receipt_status', ReceiptStatusEnum::Refunded()->value)
            ->selectRaw('
                SUM(payable_amount) as payable_amount,
                SUM(net_sale) as net_sale,
                SUM(gross_profit) as gross_profit
            ')
            ->first();

        // Check if we need yesterday's data
        $isToday = false;
        if (!empty($filters['filterPeriod'])) {
            $today = Carbon::now()->startOfDay()->format('d/m/Y - d/m/Y');
            $isToday = $today == $filters['filterPeriod'];
        }

        $yesterdayNormal = null;
        $yesterdayRefunded = null;

        if ($isToday) {
            $yesterdayQuery = Receipt::query()
                ->whereBetween('created_at', [
                    Carbon::now()->yesterday()->startOfDay(),
                    Carbon::now()->yesterday()->endOfDay()
                ]);

            // Apply time and location filters
            if (!empty($filters['filterFromHour'])) {
                $yesterdayQuery = $yesterdayQuery->whereTime('created_at', '>=', $filters['filterFromHour']);
            }
            if (!empty($filters['filterToHour'])) {
                $yesterdayQuery = $yesterdayQuery->whereTime('created_at', '<=', $filters['filterToHour']);
            }
            if (!empty($filters['filterOutlet']) && is_array($filters['filterOutlet'])) {
                $yesterdayQuery = $yesterdayQuery->whereIn('outlet_id', $filters['filterOutlet']);
            }
            if (!empty($filters['filterStaff']) && is_array($filters['filterStaff'])) {
                $yesterdayQuery = $yesterdayQuery->whereIn('staff_id', $filters['filterStaff']);
            }
            if (!empty($filters['filterOrderOption']) && is_array($filters['filterOrderOption'])) {
                $yesterdayQuery = $yesterdayQuery->whereIn('order_option_id', $filters['filterOrderOption']);
            }
            if (!empty($filters['filterPosDevice']) && is_array($filters['filterPosDevice'])) {
                $yesterdayQuery = $yesterdayQuery->whereIn('pos_device_id', $filters['filterPosDevice']);
            }

            // Get yesterday's normal data in ONE query
            $yesterdayNormal = (clone $yesterdayQuery)
                ->whereNotIn('receipt_status', [
                    ReceiptStatusEnum::Cancelled()->value,
                    ReceiptStatusEnum::Refunded()->value,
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
                ->where('receipt_status', ReceiptStatusEnum::Refunded()->value)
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
     * OPTIMIZATION: Use GROUP BY instead of N+1 queries in loops
     * Single query with GROUP BY MONTH/DATE/HOUR instead of multiple sequential queries
     */
    private function getTrendChart($sumField, $receiptStatus)
    {
        $trend = [];
        $filters = $this->pageFilters ?? [];

        // Return empty trend if no filters set
        if (empty($filters['filterYear']) && empty($filters['filterPeriod'])) {
            return $trend;
        }

        if (!empty($filters['filterYear'])) {
            // OPTIMIZATION: 1 query with GROUP BY MONTH instead of 12 separate queries
            $year = $filters['filterYear'];

            $query = Receipt::query()
                ->whereYear('created_at', $year)
                ->selectRaw('MONTH(created_at) as month, SUM(' . $sumField . ') as total');

            if ($receiptStatus == ReceiptStatusEnum::Normal()->value) {
                $query = $query->whereNotIn('receipt_status', [
                    ReceiptStatusEnum::Cancelled()->value,
                    ReceiptStatusEnum::Refunded()->value,
                ]);
            } else {
                $query = $query->where('receipt_status', $receiptStatus);
            }

            // Apply non-date filters
            if (!empty($filters['filterOutlet']) && is_array($filters['filterOutlet'])) {
                $query = $query->whereIn('outlet_id', $filters['filterOutlet']);
            }
            if (!empty($filters['filterStaff']) && is_array($filters['filterStaff'])) {
                $query = $query->whereIn('staff_id', $filters['filterStaff']);
            }
            if (!empty($filters['filterOrderOption']) && is_array($filters['filterOrderOption'])) {
                $query = $query->whereIn('order_option_id', $filters['filterOrderOption']);
            }
            if (!empty($filters['filterPosDevice']) && is_array($filters['filterPosDevice'])) {
                $query = $query->whereIn('pos_device_id', $filters['filterPosDevice']);
            }

            $results = $query->groupBy('month')->get()->keyBy('month');

            // Fill in missing months with 0
            for ($month = 1; $month <= 12; $month++) {
                $trend[$month] = $results->has($month) ? $results[$month]->total : 0;
            }
        } elseif (!empty($filters['filterPeriod'])) {
            $period = explode(' - ', $filters['filterPeriod']);
            if (count($period) < 2) {
                return $trend;
            }
            $periodStart = str_replace('/', '-', $period[0]);
            $periodEnd = str_replace('/', '-', $period[1]);

            $cStart = Carbon::parse($periodStart)->startOfDay();
            $cEnd = Carbon::parse($periodEnd)->endOfDay();

            // Check if it's exactly 1 day for hourly view
            if ($cStart->isSameDay($cEnd)) {
                // OPTIMIZATION: 1 query with GROUP BY HOUR instead of 24+ separate queries
                $startHour = 0;
                $endHour = 23;

                if (!empty($filters['filterFromHour'])) {
                    $startHour = (int)Carbon::parse($filters['filterFromHour'])->format('H');
                }
                if (!empty($filters['filterToHour'])) {
                    $endHour = (int)Carbon::parse($filters['filterToHour'])->format('H');
                }

                $query = Receipt::query()
                    ->whereDate('created_at', $cStart)
                    ->selectRaw('HOUR(created_at) as hour, SUM(' . $sumField . ') as total');

                if ($receiptStatus == ReceiptStatusEnum::Normal()->value) {
                    $query = $query->whereNotIn('receipt_status', [
                        ReceiptStatusEnum::Cancelled()->value,
                        ReceiptStatusEnum::Refunded()->value,
                    ]);
                } else {
                    $query = $query->where('receipt_status', $receiptStatus);
                }

                // Apply non-date filters only (date already set via whereDate)
                $query = $this->applyCommonFilters($query, false, false);

                $results = $query->groupBy('hour')->get()->keyBy('hour');

                // Fill in requested hours with 0 for missing data
                for ($hour = $startHour; $hour <= $endHour; $hour++) {
                    $trend[] = $results->has($hour) ? $results[$hour]->total : 0;
                }
            } else {
                // OPTIMIZATION: 1 query with GROUP BY DATE instead of N separate queries
                $query = Receipt::query()
                    ->whereBetween('created_at', [$cStart, $cEnd])
                    ->selectRaw('DATE(created_at) as date, SUM(' . $sumField . ') as total');

                if ($receiptStatus == ReceiptStatusEnum::Normal()->value) {
                    $query = $query->whereNotIn('receipt_status', [
                        ReceiptStatusEnum::Cancelled()->value,
                        ReceiptStatusEnum::Refunded()->value,
                    ]);
                } else {
                    $query = $query->where('receipt_status', $receiptStatus);
                }

                // Apply non-date filters
                if (!empty($filters['filterOutlet']) && is_array($filters['filterOutlet'])) {
                    $query = $query->whereIn('outlet_id', $filters['filterOutlet']);
                }
                if (!empty($filters['filterStaff']) && is_array($filters['filterStaff'])) {
                    $query = $query->whereIn('staff_id', $filters['filterStaff']);
                }
                if (!empty($filters['filterOrderOption']) && is_array($filters['filterOrderOption'])) {
                    $query = $query->whereIn('order_option_id', $filters['filterOrderOption']);
                }
                if (!empty($filters['filterPosDevice']) && is_array($filters['filterPosDevice'])) {
                    $query = $query->whereIn('pos_device_id', $filters['filterPosDevice']);
                }

                $results = $query->groupBy('date')->get();

                // Generate all dates in range with values
                $dates = CarbonPeriod::create($periodStart, $periodEnd);
                foreach ($dates as $date) {
                    $dateStr = $date->format('d/m/Y');
                    $result = $results->firstWhere('date', $date->format('Y-m-d'));
                    $trend[$dateStr] = $result ? $result->total : 0;
                }
            }
        }

        return $trend;
    }

    protected function getStats(): array
    {
        // OPTIMIZATION: Get all data in 2-4 queries instead of 22-33 queries
        $data = $this->getAllData();
        
        $normal = $data['normal'];
        $refunded = $data['refunded'];
        $yesterdayNormal = $data['yesterdayNormal'];
        $yesterdayRefunded = $data['yesterdayRefunded'];

        // Get trend charts (still separate queries but optimized with GROUP BY)
        $grossSaleTrend = $this->getTrendChart('gross_sale', ReceiptStatusEnum::Normal()->value);
        $refundsTrend = $this->getTrendChart('payable_amount', ReceiptStatusEnum::Refunded()->value);
        $roundingTrend = $this->getTrendChart('total_cash_rounding', ReceiptStatusEnum::Normal()->value);
        $discountTrend = $this->getTrendChart('total_discount', ReceiptStatusEnum::Normal()->value);
        $adjustmentsTrend = $this->getTrendChart('adjusted_price', ReceiptStatusEnum::Normal()->value);
        $netSaleNormalTrend = $this->getTrendChart('net_sale', ReceiptStatusEnum::Normal()->value);
        $netSaleRefundedTrend = $this->getTrendChart('net_sale', ReceiptStatusEnum::Refunded()->value);
        $payableAmountTrend = $this->getTrendChart('payable_amount', ReceiptStatusEnum::Normal()->value);
        $costTrend = $this->getTrendChart('cost', ReceiptStatusEnum::Normal()->value);
        $grossProfitNormalTrend = $this->getTrendChart('gross_profit', ReceiptStatusEnum::Normal()->value);
        $grossProfitRefundedTrend = $this->getTrendChart('gross_profit', ReceiptStatusEnum::Refunded()->value);

        // Format individual stats
        $grossSale = $this->formatStatData(
            'gross_sale',
            $normal->gross_sale ?? 0,
            $yesterdayNormal->gross_sale ?? null,
            $grossSaleTrend
        );

        $refunds = $this->formatStatData(
            'payable_amount',
            $refunded->payable_amount ?? 0,
            $yesterdayRefunded->payable_amount ?? null,
            $refundsTrend
        );

        $rounding = $this->formatStatData(
            'total_cash_rounding',
            $normal->total_cash_rounding ?? 0,
            $yesterdayNormal->total_cash_rounding ?? null,
            $roundingTrend
        );

        $totalDiscount = $this->formatStatData(
            'total_discount',
            $normal->total_discount ?? 0,
            $yesterdayNormal->total_discount ?? null,
            $discountTrend
        );

        $adjustments = $this->formatStatData(
            'adjusted_price',
            $normal->adjusted_price ?? 0,
            $yesterdayNormal->adjusted_price ?? null,
            $adjustmentsTrend
        );

        // Calculate net sale (normal - refunded)
        $netSaleCurr = ($normal->net_sale ?? 0) - ($refunded->net_sale ?? 0);
        $netSalePrev = null;
        if ($yesterdayNormal !== null) {
            $netSalePrev = ($yesterdayNormal->net_sale ?? 0) - ($yesterdayRefunded->net_sale ?? 0);
        }
        $netSaleTrendChart = array_map(function ($normalVal, $refundedVal) {
            return $normalVal - $refundedVal;
        }, $netSaleNormalTrend, $netSaleRefundedTrend);

        $netSale = $this->formatStatData('net_sale', $netSaleCurr, $netSalePrev, $netSaleTrendChart);

        $totalCollected = $this->formatStatData(
            'payable_amount',
            $normal->payable_amount ?? 0,
            $yesterdayNormal->payable_amount ?? null,
            $payableAmountTrend
        );

        $totalCost = $this->formatStatData(
            'cost',
            $normal->cost ?? 0,
            $yesterdayNormal->cost ?? null,
            $costTrend
        );

        // Calculate gross profit (normal - refunded)
        $grossProfitCurr = ($normal->gross_profit ?? 0) - ($refunded->gross_profit ?? 0);
        $grossProfitPrev = null;
        if ($yesterdayNormal !== null) {
            $grossProfitPrev = ($yesterdayNormal->gross_profit ?? 0) - ($yesterdayRefunded->gross_profit ?? 0);
        }
        $grossProfitTrendChart = array_map(function ($normalVal, $refundedVal) {
            return $normalVal - $refundedVal;
        }, $grossProfitNormalTrend, $grossProfitRefundedTrend);

        $grossProfit = $this->formatStatData('gross_profit', $grossProfitCurr, $grossProfitPrev, $grossProfitTrendChart);

        return [
            // 1. Gross Sales (Total sales before deduction)
            Stat::make('Gross Sales', 'RM ' . number_format($grossSale['currVal'], 2))
                ->chart($grossSale['trendChart'])
                ->descriptionIcon($grossSale['trendIcon'])
                ->description($grossSale['trend'])
                ->color('info')
                ->extraAttributes([
                    'class' => 'cursor-pointer hover:opacity-75 transition-opacity',
                    'wire:click' => "\$dispatch('changeFilter', { filter: 'gross_sales' })",
                ]),
            // 3. Discounts
            Stat::make('Discounts', 'RM ' . number_format($totalDiscount['currVal'], 2))
                ->chart($totalDiscount['trendChart'])
                ->descriptionIcon($totalDiscount['trendIcon'])
                ->description($totalDiscount['trend'])
                ->color('warning')
                ->extraAttributes([
                    'class' => 'cursor-pointer hover:opacity-75 transition-opacity',
                    'wire:click' => "\$dispatch('changeFilter', { filter: 'discounts' })",
                ]),

            // 4. Adjustments
            Stat::make('Adjustments', 'RM ' . number_format($adjustments['currVal'], 2))
                ->descriptionIcon($adjustments['trendIcon'])
                ->description($adjustments['trend'])
                ->chart($adjustments['trendChart'])
                ->color('warning')
                ->extraAttributes([
                    'class' => 'cursor-pointer hover:opacity-75 transition-opacity',
                    'wire:click' => "\$dispatch('changeFilter', { filter: 'adjustments' })",
                ]),

            // 2. Refunds
            Stat::make('Refunds', 'RM ' . number_format($refunds['currVal'], 2))
                ->chart($refunds['trendChart'])
                ->description($refunds['trend'])
                ->descriptionIcon($refunds['trendIcon'])
                ->color('danger')
                ->extraAttributes([
                    'class' => 'cursor-pointer hover:opacity-75 transition-opacity',
                    'wire:click' => "\$dispatch('changeFilter', { filter: 'refunds' })",
                ]),
            // Rounding
            Stat::make('Rounding', 'RM ' . number_format($rounding['currVal'], 2))
                ->chart($rounding['trendChart'])
                ->description($rounding['trend'])
                ->descriptionIcon($rounding['trendIcon'])
                ->color('gray')
                ->extraAttributes([
                    'class' => 'cursor-pointer hover:opacity-75 transition-opacity',
                    'wire:click' => "\$dispatch('changeFilter', { filter: 'rounding' })",
                ]),
            // 5. Net Sales (After discounts, refunds & adjustment)
            Stat::make('Net Sales', 'RM ' . number_format($netSale['currVal'], 2))
                ->descriptionIcon($netSale['trendIcon'])
                ->description($netSale['trend'])
                ->chart($netSale['trendChart'])
                ->color('success')
                ->extraAttributes([
                    'class' => 'cursor-pointer hover:opacity-75 transition-opacity',
                    'wire:click' => "\$dispatch('changeFilter', { filter: 'net_sales' })",
                ]),
            // 6. Total Collected (Total amount received from customers)
            Stat::make('Total Collected', 'RM ' . number_format($totalCollected['currVal'], 2))
                ->descriptionIcon($totalCollected['trendIcon'])
                ->description($totalCollected['trend'])
                ->chart($totalCollected['trendChart'])
                ->color('primary')
                ->extraAttributes([
                    'class' => 'cursor-pointer hover:opacity-75 transition-opacity',
                    'wire:click' => "\$dispatch('changeFilter', { filter: 'total_collected' })",
                ]),
            // 7. Total Cost (Cost of goods sold - COGS)
            Stat::make('Total Cost', 'RM ' . number_format($totalCost['currVal'], 2))
                ->descriptionIcon($totalCost['trendIcon'])
                ->description($totalCost['trend'])
                ->chart($totalCost['trendChart'])
                ->color('danger')
                ->extraAttributes([
                    'class' => 'cursor-pointer hover:opacity-75 transition-opacity',
                    'wire:click' => "\$dispatch('changeFilter', { filter: 'total_cost' })",
                ]),
            // 8. Gross Profit (Profit before expenses)
            Stat::make('Gross Profit', 'RM ' . number_format($grossProfit['currVal'], 2))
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
