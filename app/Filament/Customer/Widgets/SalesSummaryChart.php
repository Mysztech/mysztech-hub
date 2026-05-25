<?php

namespace App\Filament\Customer\Widgets;

use App\Enums\ReceiptStatusEnum;
use App\Models\Receipt;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Filament\Support\Colors\Color;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Livewire\Attributes\On;

class SalesSummaryChart extends ChartWidget
{
    use InteractsWithPageFilters;
    protected ?string $heading = 'Sales Summary';
    protected int|string|array $columnSpan = 'full';
    protected ?string $maxHeight = '400px';
    public ?string $filter = 'gross_sales'; //default filter
    protected ?string $pollingInterval = null; // Disabled polling - was '2s'

    protected function getFilters(): ?array
    {
        return [
            'gross_sales' => 'Gross Sales',
            'refunds' => 'Refunds',
            'rounding' => 'Rounding',
            'discounts' => 'Discounts',
            'net_sales' => 'Net Sales',
            'gross_profit' => 'Gross Profit',
            'adjustments' => 'Adjustments',
            'total_collected' => 'Total Collected',
            'total_cost' => 'Total Cost'
        ];
    }

    #[On('changeFilter')]
    public function updateFilter($filter)
    {
        $this->filter = $filter;
    }

    public function getHeading(): string
    {
        $activeFilter = $this->filter;

        return $this->getFilters()[$activeFilter] . ' Summary';
    }

    private function queryData()
    {
        $year = $this->pageFilters['filterYear'] ?? Carbon::now()->year;
        $activeFilter = $this->filter;

        //correct column name
        $column = match ($activeFilter) {
            'gross_sales' => 'gross_sale',
            'refunds' => 'payable_amount',
            'rounding' => 'total_cash_rounding',
            'discounts' => 'total_discount',
            'net_sales' => 'net_sale',
            'gross_profit' => 'gross_profit',
            'adjustments' => 'adjusted_price',
            'total_collected' => 'payable_amount',
            'total_cost' => 'cost'
        };

        $status = ReceiptStatusEnum::Normal()->value;
        if ($activeFilter == 'refunds') {
            $status = ReceiptStatusEnum::Refunded()->value;
        }

        // Net sales and gross profit need special handling: Normal - Cancelled - Refunded
        $needsDeduction = in_array($activeFilter, ['net_sales', 'gross_profit']);

        if (isset($this->pageFilters['filterPeriod'])) {

            // Handle when filterPeriod is a string (legacy format)
            $period = explode(' - ', $this->pageFilters['filterPeriod']);
            $periodStart = str_replace('/', '-', $period[0]);
            $periodEnd = str_replace('/', '-', $period[1]);

            $cStart = Carbon::parse($periodStart)->startOfDay();
            $cEnd = Carbon::parse($periodEnd)->endOfDay();
            $dates = CarbonPeriod::between($cStart, $cEnd);
            $dates = $dates->toArray();

            // Check if it's exactly 1 day for hourly view
            if ($cStart->isSameDay($cEnd)) {
                // Hourly view for single day
                $chartData = [];
                $hourLabels = [];

                // Determine hour range based on filters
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

                    if ($needsDeduction) {
                        // For net_sales and gross_profit: calculate as Normal - Cancelled - Refunded
                        $queryNormal = Receipt::query();
                        $queryNormal = $this->applyFiltersExceptHours($queryNormal);
                        $normalSum = $queryNormal->whereNotIn('receipt_status', [
                            ReceiptStatusEnum::Cancelled()->value,
                            ReceiptStatusEnum::Refunded()->value
                        ])->whereBetween('created_at', [$hourStart, $hourEnd])
                            ->sum($column);

                        $queryCancelled = Receipt::query();
                        $queryCancelled = $this->applyFiltersExceptHours($queryCancelled);
                        $cancelledSum = $queryCancelled->where('receipt_status', ReceiptStatusEnum::Cancelled()->value)
                            ->whereBetween('created_at', [$hourStart, $hourEnd])
                            ->sum($column);

                        $queryRefunded = Receipt::query();
                        $queryRefunded = $this->applyFiltersExceptHours($queryRefunded);
                        $refundedSum = $queryRefunded->where('receipt_status', ReceiptStatusEnum::Refunded()->value)
                            ->whereBetween('created_at', [$hourStart, $hourEnd])
                            ->sum($column);

                        $chartData[] = $normalSum - $cancelledSum - $refundedSum;
                    } else {
                        $query = Receipt::query();
                        // Apply other filters but not hour filters since we're already filtering by hour range
                        $query = $this->applyFiltersExceptHours($query);

                        if ($status == ReceiptStatusEnum::Normal()->value) {
                            $chartData[] = $query->whereNotIn('receipt_status', [
                                ReceiptStatusEnum::Cancelled()->value,
                                ReceiptStatusEnum::Refunded()->value
                            ])->whereBetween('created_at', [$hourStart, $hourEnd])
                                ->sum($column);
                        } else {
                            $chartData[] = $query->where('receipt_status', $status)
                                ->whereBetween('created_at', [$hourStart, $hourEnd])
                                ->sum($column);
                        }
                    }

                    $hourLabels[] = sprintf('%02d:00', $hour);
                }

                return [
                    'data' => array_values($chartData),
                    'labels' => $hourLabels,
                ];
            } elseif ($cStart->diffInDays($cEnd) <= 31) {
                //if has <= 31 days, use day
                $chartData = [];
                foreach ($dates as $date) {
                    $dbDate = $date->format('Y-m-d');

                    if ($needsDeduction) {
                        // For net_sales and gross_profit: calculate as Normal - Cancelled - Refunded
                        $queryNormal = Receipt::query();
                        $queryNormal = $this->applyFilters($queryNormal);
                        $normalSum = $queryNormal->whereNotIn('receipt_status', [
                            ReceiptStatusEnum::Cancelled()->value,
                            ReceiptStatusEnum::Refunded()->value
                        ])->whereDate('created_at', $dbDate)
                            ->sum($column);

                        $queryCancelled = Receipt::query();
                        $queryCancelled = $this->applyFilters($queryCancelled);
                        $cancelledSum = $queryCancelled->where('receipt_status', ReceiptStatusEnum::Cancelled()->value)
                            ->whereDate('created_at', $dbDate)
                            ->sum($column);

                        $queryRefunded = Receipt::query();
                        $queryRefunded = $this->applyFilters($queryRefunded);
                        $refundedSum = $queryRefunded->where('receipt_status', ReceiptStatusEnum::Refunded()->value)
                            ->whereDate('created_at', $dbDate)
                            ->sum($column);

                        $chartData[] = $normalSum - $cancelledSum - $refundedSum;
                    } else {
                        $query = Receipt::query();
                        $query = $this->applyFilters($query);

                        if ($status == ReceiptStatusEnum::Normal()->value) {
                            $chartData[] = $query->whereNotIn('receipt_status', [
                                ReceiptStatusEnum::Cancelled()->value,
                                ReceiptStatusEnum::Refunded()->value
                            ])->whereDate('created_at', $dbDate)
                                ->sum($column);
                        } else {
                            $chartData[] = $query->where('receipt_status', $status)
                                ->whereDate('created_at', $dbDate)
                                ->sum($column);
                        }
                    }
                }
                return [
                    'data' => array_values($chartData),
                    'labels' => array_map(fn($d) => $d->format('d/m/Y'), $dates),
                ];
            } else {
                //if has > 31 days, use month
                //get months
                $months = array_unique(array_map(fn($d) => ['M' => $d->format('F'), 'Y' => $d->format('Y'), 'm' => $d->format('m')], $dates), SORT_REGULAR);
                $months = array_values($months);

                $chartData = [];
                for ($month = 0; $month < count($months); $month++) {
                    $startOfMonth = now()->setYear((int) $months[$month]['Y'])->setMonth((int) $months[$month]['m'])->startOfMonth();
                    $endOfMonth = now()->setYear((int) $months[$month]['Y'])->setMonth((int) $months[$month]['m'])->endOfMonth();

                    if ($needsDeduction) {
                        // For net_sales and gross_profit: calculate as Normal - Cancelled - Refunded
                        $queryNormal = Receipt::query();
                        $queryNormal = $this->applyFilters($queryNormal);
                        $normalSum = $queryNormal->whereNotIn('receipt_status', [
                            ReceiptStatusEnum::Cancelled()->value,
                            ReceiptStatusEnum::Refunded()->value
                        ])->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                            ->sum($column);

                        $queryCancelled = Receipt::query();
                        $queryCancelled = $this->applyFilters($queryCancelled);
                        $cancelledSum = $queryCancelled->where('receipt_status', ReceiptStatusEnum::Cancelled()->value)
                            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                            ->sum($column);

                        $queryRefunded = Receipt::query();
                        $queryRefunded = $this->applyFilters($queryRefunded);
                        $refundedSum = $queryRefunded->where('receipt_status', ReceiptStatusEnum::Refunded()->value)
                            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                            ->sum($column);

                        $chartData[$month] = $normalSum - $cancelledSum - $refundedSum;
                    } else {
                        $query = Receipt::query();
                        $query = $this->applyFilters($query);

                        if ($status == ReceiptStatusEnum::Normal()->value) {
                            $chartData[$month] = $query->whereNotIn('receipt_status', [
                                ReceiptStatusEnum::Cancelled()->value,
                                ReceiptStatusEnum::Refunded()->value
                            ])->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                ->sum($column);
                        } else {
                            $chartData[$month] = $query->where('receipt_status', $status)
                                ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                ->sum($column);
                        }
                    }
                }
                return [
                    'labels' => array_map(fn($d) => $d['M'] . ' ' . $d['Y'], $months),
                    'data' => array_values($chartData)
                ];
            }
        } else {
            $chartData = [];
            for ($month = 1; $month <= 12; $month++) {
                $startOfMonth = now()->setYear((int) $year)->setMonth($month)->startOfMonth();
                $endOfMonth = now()->setYear((int) $year)->setMonth($month)->endOfMonth();

                if ($needsDeduction) {
                    // For net_sales and gross_profit: calculate as Normal - Cancelled - Refunded
                    $queryNormal = Receipt::query();
                    $queryNormal = $this->applyFilters($queryNormal);
                    $normalSum = $queryNormal->whereNotIn('receipt_status', [
                        ReceiptStatusEnum::Cancelled()->value,
                        ReceiptStatusEnum::Refunded()->value
                    ])->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->sum($column);

                    $queryCancelled = Receipt::query();
                    $queryCancelled = $this->applyFilters($queryCancelled);
                    $cancelledSum = $queryCancelled->where('receipt_status', ReceiptStatusEnum::Cancelled()->value)
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->sum($column);

                    $queryRefunded = Receipt::query();
                    $queryRefunded = $this->applyFilters($queryRefunded);
                    $refundedSum = $queryRefunded->where('receipt_status', ReceiptStatusEnum::Refunded()->value)
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->sum($column);

                    $chartData[$month] = $normalSum - $cancelledSum - $refundedSum;
                } else {
                    $query = Receipt::query();
                    $query = $this->applyFilters($query);

                    if ($status == ReceiptStatusEnum::Normal()->value) {
                        $chartData[$month] = $query->whereNotIn('receipt_status', [
                            ReceiptStatusEnum::Cancelled()->value,
                            ReceiptStatusEnum::Refunded()->value
                        ])->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                            ->sum($column);
                    } else {
                        $chartData[$month] = $query->where('receipt_status', $status)
                            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                            ->sum($column);
                    }
                }
            }
            return [
                'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                'data' => array_values($chartData)
            ];
        }
    }

    private function applyFilters($query)
    {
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

        return $query;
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

    protected function getData(): array
    {
        $activeFilter = $this->filter;

        $labels = [
            'gross_sales' => 'Gross Sales',
            'refunds' => 'Refunds',
            'rounding' => 'Rounding',
            'discounts' => 'Discounts',
            'net_sales' => 'Net Sales',
            'gross_profit' => 'Gross Profit',
            'adjustments' => 'Adjustments',
            'total_collected' => 'Total Collected',
            'total_cost' => 'Total Cost',
        ];

        $color = match ($activeFilter) {
            'gross_sales' => Color::Blue[400],
            'net_sales' => Color::Green[400],
            'refunds' => Color::Red[400],
            'rounding' => Color::Gray[400],
            'discounts' => Color::Orange[400],
            'gross_profit' => Color::Cyan[400],
            'adjustments' => Color::Purple[400],
            'total_collected' => Color::Blue[600],
            'total_cost' => Color::Red[600],
            default => Color::Blue[400],
        };

        $fillColor = match ($activeFilter) {
            'gross_sales' => Color::Blue[100],
            'net_sales' => Color::Green[100],
            'refunds' => Color::Red[100],
            'rounding' => Color::Gray[100],
            'discounts' => Color::Orange[100],
            'gross_profit' => Color::Cyan[100],
            'adjustments' => Color::Purple[100],
            'total_collected' => Color::Blue[200],
            'total_cost' => Color::Red[200],
            default => Color::Blue[100],
        };

        $color = 'rgb(' . $color . ')';
        $fillColor = 'rgb(' . $fillColor . ')';

        return [
            'datasets' => [
                [
                    'label' => $labels[$activeFilter],
                    'data' => $this->queryData()['data'],
                    'fill' => 'origin',
                    'tension' => '0.2',
                    'backgroundColor' => $fillColor,
                    'borderColor' => $color,
                ],
            ],
            'labels' => $this->queryData()['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
