<?php

namespace App\Filament\Customer\Widgets;

use App\Enums\ReceiptStatusEnum;
use App\Models\Receipt;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SalesSummaryStatsOverview extends BaseWidget
{
    use InteractsWithPageFilters;

    protected function getColumns(): int
    {
        return 3; // 8 cards will be displayed in 3 rows with 3 columns each
    }

    private function getTrendValue($prevVal, $currentValue)
    {
        // show trend value only if the filter is for today
        if ($prevVal === null) {
            return [
                'trend' => null,
                'trendIcon' => null,
            ];
        }

        // Calculate the difference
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

    private function getTrendChart($sumField, $receiptStatus)
    {

        $trend = [];
        if (isset($this->pageFilters['filterYear'])) {
            $year = $this->pageFilters['filterYear'] ?? Carbon::now()->year;
            for ($month = 1; $month <= 12; $month++) {
                $startOfMonth = now()->setYear((int) $year)->setMonth($month)->startOfMonth();
                $endOfMonth = now()->setYear((int) $year)->setMonth($month)->endOfMonth();

                $query = Receipt::whereYear('created_at', $year)
                    ->whereBetween('created_at', [$startOfMonth, $endOfMonth]);

                if ($receiptStatus == ReceiptStatusEnum::Normal()->value) {
                    $trend[$month] = $query->whereNotIn('receipt_status', [
                        ReceiptStatusEnum::Cancelled()->value,
                        ReceiptStatusEnum::Refunded()->value,
                    ])->sum($sumField);
                } else {
                    $trend[$month] = $query->where('receipt_status', $receiptStatus)
                        ->sum($sumField);
                }
            }
        } else {
            $period = explode(' - ', $this->pageFilters['filterPeriod']);
            $periodStart = str_replace('/', '-', $period[0]);
            $periodEnd = str_replace('/', '-', $period[1]);

            $cStart = Carbon::parse($periodStart)->startOfDay();
            $cEnd = Carbon::parse($periodEnd)->endOfDay();

            // Check if it's exactly 1 day for hourly view
            if ($cStart->isSameDay($cEnd)) {
                // Hourly view for single day
                $startHour = 0;
                $endHour = 23;

                if (isset($this->pageFilters['filterFromHour'])) {
                    $startHour = (int) Carbon::parse($this->pageFilters['filterFromHour'])->format('H');
                }

                if (isset($this->pageFilters['filterToHour'])) {
                    $endHour = (int) Carbon::parse($this->pageFilters['filterToHour'])->format('H');
                }

                for ($hour = $startHour; $hour <= $endHour; $hour++) {
                    $hourStart = $cStart->copy()->setHour($hour)->setMinute(0)->setSecond(0);
                    $hourEnd = $cStart->copy()->setHour($hour)->setMinute(59)->setSecond(59);

                    $query = Receipt::query();
                    $query = $this->applyFiltersExceptHours($query);

                    if ($receiptStatus == ReceiptStatusEnum::Normal()->value) {
                        $trend[] = $query->whereNotIn('receipt_status', [
                            ReceiptStatusEnum::Cancelled()->value,
                            ReceiptStatusEnum::Refunded()->value,
                        ])->whereBetween('created_at', [$hourStart, $hourEnd])
                            ->sum($sumField);
                    } else {
                        $trend[] = $query->where('receipt_status', $receiptStatus)
                            ->whereBetween('created_at', [$hourStart, $hourEnd])
                            ->sum($sumField);
                    }
                }
            } else {
                // Create a CarbonPeriod for each day
                $dates = CarbonPeriod::create($periodStart, $periodEnd);

                foreach ($dates as $date) {
                    $startOfDay = $date->copy()->startOfDay();
                    $endOfDay = $date->copy()->endOfDay();

                    $query = Receipt::whereDate('created_at', $date);

                    if ($receiptStatus == ReceiptStatusEnum::Normal()->value) {
                        $trend[$date->format('d/m/Y')] = $query->whereNotIn('receipt_status', [
                            ReceiptStatusEnum::Cancelled()->value,
                            ReceiptStatusEnum::Refunded()->value,
                        ])->sum($sumField);
                    } else {
                        $trend[$date->format('d/m/Y')] = $query->where('receipt_status', $receiptStatus)
                            ->sum($sumField);
                    }
                }
            }
        }

        return $trend;
    }

    private function applyFiltersExceptHours($query)
    {
        // Apply all filters except hour filters (used in hourly view where we handle hours manually)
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

        return $query;
    }

    private function getData($sumField, $receiptStatus = null)
    {
        if ($receiptStatus == null) {
            $receiptStatus = ReceiptStatusEnum::Normal()->value;
        }

        $query = Receipt::query();
        if (isset($this->pageFilters['filterPeriod'])) {

            $period = explode(' - ', $this->pageFilters['filterPeriod']);
            $periodStart = str_replace('/', '-', $period[0]);
            $periodEnd = str_replace('/', '-', $period[1]);

            $query = $query->whereBetween('created_at', [Carbon::parse($periodStart)->startOfDay(), Carbon::parse($periodEnd)->endOfDay()]);
        }

        if (isset($this->pageFilters['filterYear'])) {
            $query = $query->whereYear('created_at', $this->pageFilters['filterYear']);
        }

        if (isset($this->pageFilters['filterFromHour'])) {
            $query = $query->whereTime('created_at', '>=', $this->pageFilters['filterFromHour']);
        }

        if (isset($this->pageFilters['filterToHour'])) {
            $query = $query->whereTime('created_at', '<=', $this->pageFilters['filterToHour']);
        }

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

        // For normal sales data, exclude cancelled receipts. For refunds, use the specific status.
        if ($receiptStatus == ReceiptStatusEnum::Normal()->value) {
            $currVal = $query->whereNotIn('receipt_status', [
                ReceiptStatusEnum::Cancelled()->value,
                ReceiptStatusEnum::Refunded()->value,
            ])->get()->sum($sumField);
        } else {
            $currVal = $query->where('receipt_status', $receiptStatus)
                ->get()->sum($sumField);
        }

        // only show trend value if the filter is on today
        $isToday = false;
        if (! empty($this->pageFilters['filterPeriod'])) {
            $today = Carbon::now()->startOfDay()->format('d/m/Y - d/m/Y');
            $isToday = $today == $this->pageFilters['filterPeriod'];
        }
        $prevVal = null;
        if ($isToday) {
            // Clone the base query and rebuild it for yesterday's data
            $yesterdayQuery = Receipt::query();

            // Apply the same filters except the date filter
            if (isset($this->pageFilters['filterFromHour'])) {
                $yesterdayQuery = $yesterdayQuery->whereTime('created_at', '>=', $this->pageFilters['filterFromHour']);
            }

            if (isset($this->pageFilters['filterToHour'])) {
                $yesterdayQuery = $yesterdayQuery->whereTime('created_at', '<=', $this->pageFilters['filterToHour']);
            }

            if (isset($this->pageFilters['filterOutlet']) && count($this->pageFilters['filterOutlet']) > 0) {
                $yesterdayQuery = $yesterdayQuery->whereIn('outlet_id', $this->pageFilters['filterOutlet']);
            }

            if (isset($this->pageFilters['filterStaff']) && count($this->pageFilters['filterStaff']) > 0) {
                $yesterdayQuery = $yesterdayQuery->whereIn('staff_id', $this->pageFilters['filterStaff']);
            }

            if (isset($this->pageFilters['filterOrderOption']) && count($this->pageFilters['filterOrderOption']) > 0) {
                $yesterdayQuery = $yesterdayQuery->whereIn('order_option_id', $this->pageFilters['filterOrderOption']);
            }

            if (isset($this->pageFilters['filterPosDevice']) && count($this->pageFilters['filterPosDevice']) > 0) {
                $yesterdayQuery = $yesterdayQuery->whereIn('pos_device_id', $this->pageFilters['filterPosDevice']);
            }

            // Add yesterday's date filter
            $yesterdayQuery = $yesterdayQuery->whereBetween('created_at', [Carbon::now()->yesterday()->startOfDay(), Carbon::now()->yesterday()->endOfDay()]);

            if ($receiptStatus == ReceiptStatusEnum::Normal()->value) {
                $prevVal = $yesterdayQuery->whereNotIn('receipt_status', [
                    ReceiptStatusEnum::Cancelled()->value,
                    ReceiptStatusEnum::Refunded()->value,
                ])->get()->sum($sumField);
            } else {
                $prevVal = $yesterdayQuery->where('receipt_status', $receiptStatus)
                    ->get()->sum($sumField);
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

        $totalCollected = $this->getData('total_collected');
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
