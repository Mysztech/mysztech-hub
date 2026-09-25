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

    public ?string $filter = 'gross_sales'; // default filter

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
            'total_cost' => 'Total Cost',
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

        return $this->getFilters()[$activeFilter].' Summary';
    }

    private function queryData()
    {
        $year = $this->pageFilters['filterYear'] ?? Carbon::now()->year;
        $activeFilter = $this->filter;

        // correct column name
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

        // Cast to string: receipt_status is varchar on Postgres (enum()
        // migrates to varchar + check constraint there), which has no
        // `= integer` operator.
        $normalStatus = (string) ReceiptStatusEnum::Normal()->value;
        $refundedStatus = (string) ReceiptStatusEnum::Refunded()->value;
        $cancelledStatus = (string) ReceiptStatusEnum::Cancelled()->value;

        $status = $normalStatus;
        if ($activeFilter == 'refunds') {
            $status = $refundedStatus;
        }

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
                // OPTIMIZED: Single query with GROUP BY HOUR instead of N queries
                // Determine hour range based on filters
                $startHour = 0;
                $endHour = 23;

                if (isset($this->pageFilters['filterFromHour'])) {
                    $startHour = (int) Carbon::parse($this->pageFilters['filterFromHour'])->format('H');
                }

                if (isset($this->pageFilters['filterToHour'])) {
                    $endHour = (int) Carbon::parse($this->pageFilters['filterToHour'])->format('H');
                }

                $query = Receipt::query()
                    ->whereDate('created_at', $cStart)
<<<<<<< HEAD
                    ->selectRaw('HOUR(created_at) as hour, SUM(' . $column . ') as total')
                    ->groupBy('hour');
=======
                    ->selectRaw('EXTRACT(HOUR FROM created_at)::int as hour, SUM('.$column.') as total')
                    // PostgreSQL requires GROUP BY to reference the same
                    // expression as the SELECT list, not its alias.
                    ->groupByRaw('EXTRACT(HOUR FROM created_at)');
>>>>>>> fb140a70441cc55547783a88dd6b5fc82f59026c

                // Apply other filters but not hour filters
                $query = $this->applyFiltersExceptHours($query);

                if ($status == $normalStatus) {
                    $query->whereNotIn('receipt_status', [
                        $cancelledStatus,
                        $refundedStatus,
                    ]);
                } else {
                    $query->where('receipt_status', $status);
                }

                $results = $query->get()->keyBy('hour');

                // Only show hours that have actual data (no padding with zeros)
                if ($results->isEmpty()) {
                    return ['data' => [], 'labels' => []];
                }

                // Get the actual hour range from data
                $actualMinHour = $results->keys()->min();
                $actualMaxHour = $results->keys()->max();

                // Use filter range if specified, otherwise use data range
                $displayStartHour = max($startHour, $actualMinHour);
                $displayEndHour = min($endHour, $actualMaxHour);

                $chartData = [];
                $hourLabels = [];
                for ($hour = $displayStartHour; $hour <= $displayEndHour; $hour++) {
                    $chartData[] = $results->has($hour) ? (float) $results[$hour]->total : 0;
                    $hourLabels[] = sprintf('%02d:00', $hour);
                }

                return [
                    'data' => $chartData,
                    'labels' => $hourLabels,
                ];
            } elseif ($cStart->diffInDays($cEnd) <= 31) {
                // OPTIMIZED: Single query with GROUP BY DATE instead of N queries
                $query = Receipt::query()
                    ->whereBetween('created_at', [$cStart, $cEnd])
<<<<<<< HEAD
                    ->selectRaw('DATE(created_at) as date, SUM(' . $column . ') as total')
                    ->groupBy('date');
=======
                    ->selectRaw('DATE(created_at) as date, SUM('.$column.') as total')
                    // DATE() is valid on PostgreSQL too; only the alias-based
                    // GROUP BY needs to become the raw expression.
                    ->groupByRaw('DATE(created_at)');
>>>>>>> fb140a70441cc55547783a88dd6b5fc82f59026c

                $query = $this->applyFilters($query);

                if ($status == $normalStatus) {
                    $query->whereNotIn('receipt_status', [
                        $cancelledStatus,
                        $refundedStatus,
                    ]);
                } else {
                    $query->where('receipt_status', $status);
                }

                $results = $query->get()->keyBy('date');

                // Fill in all dates in range with 0 for missing data
                $chartData = [];
                $dateLabels = [];
                foreach ($dates as $date) {
                    $dateStr = $date->format('Y-m-d');
                    $chartData[] = $results->has($dateStr) ? (float) $results[$dateStr]->total : 0;
                    $dateLabels[] = $date->format('d/m/Y');
                }

                return [
                    'data' => $chartData,
                    'labels' => $dateLabels,
                ];
            } else {
                // OPTIMIZED: Single query with GROUP BY YEAR-MONTH instead of N queries
                // get months
                $months = array_unique(array_map(fn ($d) => ['M' => $d->format('F'), 'Y' => $d->format('Y'), 'm' => $d->format('m')], $dates), SORT_REGULAR);
                $months = array_values($months);

                $query = Receipt::query()
                    ->whereBetween('created_at', [$cStart, $cEnd])
<<<<<<< HEAD
                    ->selectRaw('YEAR(created_at) as year, MONTH(created_at) as month, SUM(' . $column . ') as total')
                    ->groupBy('year', 'month');
=======
                    ->selectRaw('EXTRACT(YEAR FROM created_at)::int as year, EXTRACT(MONTH FROM created_at)::int as month, SUM('.$column.') as total')
                    ->groupByRaw('EXTRACT(YEAR FROM created_at), EXTRACT(MONTH FROM created_at)');
>>>>>>> fb140a70441cc55547783a88dd6b5fc82f59026c

                $query = $this->applyFilters($query);

                if ($status == $normalStatus) {
                    $query->whereNotIn('receipt_status', [
                        $cancelledStatus,
                        $refundedStatus,
                    ]);
                } else {
                    $query->where('receipt_status', $status);
                }

                $results = $query->get();

                // Create lookup map for results
                $resultMap = [];
                foreach ($results as $result) {
                    $key = $result->year.'-'.str_pad($result->month, 2, '0', STR_PAD_LEFT);
                    $resultMap[$key] = (float) $result->total;
                }

                // Fill in all months with data
                $chartData = [];
                foreach ($months as $monthData) {
                    $key = $monthData['Y'].'-'.str_pad($monthData['m'], 2, '0', STR_PAD_LEFT);
                    $chartData[] = $resultMap[$key] ?? 0;
                }

                return [
                    'labels' => array_map(fn ($d) => $d['M'].' '.$d['Y'], $months),
                    'data' => $chartData,
                ];
            }
        } else {
            // OPTIMIZED: Single query with GROUP BY MONTH instead of 12 queries
            $query = Receipt::query()
                ->whereYear('created_at', $year)
<<<<<<< HEAD
                ->selectRaw('MONTH(created_at) as month, SUM(' . $column . ') as total')
                ->groupBy('month');
=======
                ->selectRaw('EXTRACT(MONTH FROM created_at)::int as month, SUM('.$column.') as total')
                ->groupByRaw('EXTRACT(MONTH FROM created_at)');
>>>>>>> fb140a70441cc55547783a88dd6b5fc82f59026c

            $query = $this->applyFilters($query);

            if ($status == $normalStatus) {
                $query->whereNotIn('receipt_status', [
                    $cancelledStatus,
                    $refundedStatus,
                ]);
            } else {
                $query->where('receipt_status', $status);
            }

            $results = $query->get()->keyBy('month');

            // Fill in all 12 months with 0 for missing data
            $chartData = [];
            for ($month = 1; $month <= 12; $month++) {
                $chartData[$month] = $results->has($month) ? (float) $results[$month]->total : 0;
            }

            return [
                'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                'data' => array_values($chartData),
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

        $color = 'rgb('.$color.')';
        $fillColor = 'rgb('.$fillColor.')';

        // OPTIMIZATION: Call queryData() once instead of twice
        $chartData = $this->queryData();

        return [
            'datasets' => [
                [
                    'label' => $labels[$activeFilter],
                    'data' => $chartData['data'],
                    'fill' => 'origin',
                    'tension' => '0.2',
                    'backgroundColor' => $fillColor,
                    'borderColor' => $color,
                ],
            ],
            'labels' => $chartData['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
