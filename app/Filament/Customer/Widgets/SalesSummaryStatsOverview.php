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
     * OPTIMIZATION: Use database SUM() instead of ->get()->sum()
     * This executes aggregation at database level, not in PHP
     */
    private function getData($sumField, $receiptStatus = null)
    {
        if ($receiptStatus == null) {
            $receiptStatus = ReceiptStatusEnum::Normal()->value;
        }

        $filters = $this->pageFilters ?? [];

        // Current period data
        $query = Receipt::query();
        $query = $this->applyCommonFilters($query, true, true);

        if ($receiptStatus == ReceiptStatusEnum::Normal()->value) {
            $currVal = $query->whereNotIn('receipt_status', [
                ReceiptStatusEnum::Cancelled()->value,
                ReceiptStatusEnum::Refunded()->value,
            ])->sum($sumField);
        } else {
            $currVal = $query->where('receipt_status', $receiptStatus)->sum($sumField);
        }

        // Yesterday's data - only if today filter is active
        $isToday = false;
        if (!empty($filters['filterPeriod'])) {
            $today = Carbon::now()->startOfDay()->format('d/m/Y - d/m/Y');
            $isToday = $today == $filters['filterPeriod'];
        }
        
        $prevVal = null;
        if ($isToday) {
            $yesterdayQuery = Receipt::query();
            $yesterdayQuery = $yesterdayQuery->whereBetween('created_at', [
                Carbon::now()->yesterday()->startOfDay(),
                Carbon::now()->yesterday()->endOfDay()
            ]);

            // Apply time and location filters only (not date)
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

            if ($receiptStatus == ReceiptStatusEnum::Normal()->value) {
                $prevVal = $yesterdayQuery->whereNotIn('receipt_status', [
                    ReceiptStatusEnum::Cancelled()->value,
                    ReceiptStatusEnum::Refunded()->value,
                ])->sum($sumField);
            } else {
                $prevVal = $yesterdayQuery->where('receipt_status', $receiptStatus)->sum($sumField);
            }
        }

        $trend = $this->getTrendValue($prevVal, $currVal);
        $trendChart = $this->getTrendChart($sumField, $receiptStatus);

        return [
            'currVal' => $currVal,
            'prevVal' => $prevVal,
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

        $grossSale = $this->getData('gross_sale');
        $refunds = $this->getData('payable_amount', ReceiptStatusEnum::Refunded()->value);
        $rounding = $this->getData('total_cash_rounding');
        $totalDiscount = $this->getData('total_discount');
        $adjustments = $this->getData('adjusted_price');

        // Net sale and gross profit need to subtract refunded and cancelled amounts
        $netSaleNormal = $this->getData('net_sale');
        $netSaleRefunded = $this->getData('net_sale', ReceiptStatusEnum::Refunded()->value);
        $netSaleCancelled = $this->getData('net_sale', ReceiptStatusEnum::Cancelled()->value);
        $netSale = [
            'currVal' => $netSaleNormal['currVal'] - $netSaleRefunded['currVal'] - $netSaleCancelled['currVal'],
            'prevVal' => $netSaleNormal['prevVal'] !== null ? $netSaleNormal['prevVal'] - ($netSaleRefunded['prevVal'] ?? 0) - ($netSaleCancelled['prevVal'] ?? 0) : null,
            'trend' => null,
            'trendIcon' => null,
            'trendChart' => array_map(function ($normal, $refunded, $cancelled) {
                return $normal - $refunded - $cancelled;
            }, $netSaleNormal['trendChart'], $netSaleRefunded['trendChart'], $netSaleCancelled['trendChart']),
        ];
        // Recalculate trend for net sale
        $netSaleTrend = $this->getTrendValue($netSale['prevVal'], $netSale['currVal']);
        $netSale['trend'] = $netSaleTrend['trend'];
        $netSale['trendIcon'] = $netSaleTrend['trendIcon'];

        $totalCollected = $this->getData('payable_amount');
        $totalCost = $this->getData('cost');

        $grossProfitNormal = $this->getData('gross_profit');
        $grossProfitRefunded = $this->getData('gross_profit', ReceiptStatusEnum::Refunded()->value);
        $grossProfitCancelled = $this->getData('gross_profit', ReceiptStatusEnum::Cancelled()->value);
        $grossProfit = [
            'currVal' => $grossProfitNormal['currVal'] - $grossProfitRefunded['currVal'] - $grossProfitCancelled['currVal'],
            'prevVal' => $grossProfitNormal['prevVal'] !== null ? $grossProfitNormal['prevVal'] - ($grossProfitRefunded['prevVal'] ?? 0) - ($grossProfitCancelled['prevVal'] ?? 0) : null,
            'trend' => null,
            'trendIcon' => null,
            'trendChart' => array_map(function ($normal, $refunded, $cancelled) {
                return $normal - $refunded - $cancelled;
            }, $grossProfitNormal['trendChart'], $grossProfitRefunded['trendChart'], $grossProfitCancelled['trendChart']),
        ];
        // Recalculate trend for gross profit
        $grossProfitTrend = $this->getTrendValue($grossProfit['prevVal'], $grossProfit['currVal']);
        $grossProfit['trend'] = $grossProfitTrend['trend'];
        $grossProfit['trendIcon'] = $grossProfitTrend['trendIcon'];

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
