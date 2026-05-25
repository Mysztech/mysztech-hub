<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Company;
use App\Models\Item;
use App\Models\Outlet;
use App\Models\PosDevice;
use App\Models\Staff;
use App\Models\User;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class SystemOverviewChart extends ChartWidget
{
    protected ?string $heading = 'System Overview Trends';

    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected static ?string $maxHeight = '300px';

    public ?string $filter = 'month';

    /**
     * Get company IDs that the current user can access.
     * Returns null if user has global access (no filtering needed).
     */
    protected function getAccessibleCompanyIds(): ?array
    {
        $user = auth()->user();

        if (!$user) {
            return [];
        }

        // If user has global_access permission, return null (no filtering)
        if ($user->hasDirectPermission('global_access')) {
            return null;
        }

        // Otherwise, return only companies registered by this user
        return Company::withoutGlobalScopes()
            ->where('registered_by', $user->id)
            ->pluck('id')
            ->toArray();
    }

    protected function getData(): array
    {
        $companyIds = $this->getAccessibleCompanyIds();

        // Determine the date range based on filter
        $dateFormat = 'M d';
        $sqlDateFormat = '%b %d';

        switch ($this->filter) {
            case 'week':
                $startDate = now()->subWeek();
                $groupBy = 'DATE(created_at)';
                $dateFormat = 'D';
                $sqlDateFormat = '%a';
                $periods = 7;
                break;
            case 'month':
                $startDate = now()->subMonth();
                $groupBy = 'DATE(created_at)';
                $periods = 30;
                break;
            case '3months':
                $startDate = now()->subMonths(3);
                $groupBy = 'DATE(created_at)';
                $periods = 90;
                break;
            case '6months':
                $startDate = now()->subMonths(6);
                $groupBy = 'YEAR(created_at), MONTH(created_at)';
                $dateFormat = 'M Y';
                $sqlDateFormat = '%b %Y';
                $periods = 6;
                break;
            case 'year':
                $startDate = now()->subYear();
                $groupBy = 'YEAR(created_at), MONTH(created_at)';
                $dateFormat = 'M Y';
                $sqlDateFormat = '%b %Y';
                $periods = 12;
                break;
            default:
                $startDate = now()->subMonth();
                $groupBy = 'DATE(created_at)';
                $periods = 30;
        }

        // Generate labels
        $labels = [];
        $dates = [];

        if (in_array($this->filter, ['6months', 'year'])) {
            // Monthly labels
            $monthCount = $this->filter === '6months' ? 6 : 12;
            for ($i = $monthCount - 1; $i >= 0; $i--) {
                $date = now()->subMonths($i);
                $labels[] = $date->format($dateFormat);
                $dates[] = $date;
            }
        } else {
            // Daily labels
            $dayCount = $this->filter === 'week' ? 7 : ($this->filter === '3months' ? 90 : 30);
            for ($i = $dayCount - 1; $i >= 0; $i--) {
                $date = now()->subDays($i);
                $labels[] = $date->format($dateFormat);
                $dates[] = $date;
            }
        }

        // Get data for each metric
        $companiesData = $this->getMetricData(Company::class, $dates, $companyIds, null);
        $usersData = $this->getMetricData(User::class, $dates, $companyIds, 'staff.company');
        $staffData = $this->getMetricData(Staff::class, $dates, $companyIds, 'company');
        $outletsData = $this->getMetricData(Outlet::class, $dates, $companyIds, 'company');
        $itemsData = $this->getMetricData(Item::class, $dates, $companyIds, 'category');
        $posDevicesData = $this->getMetricData(PosDevice::class, $dates, $companyIds, 'outlet');

        return [
            'datasets' => [
                [
                    'label' => 'Companies',
                    'data' => $companiesData,
                    'borderColor' => 'rgb(34, 197, 94)',
                    'backgroundColor' => 'rgba(34, 197, 94, 0.1)',
                ],
                [
                    'label' => 'Users',
                    'data' => $usersData,
                    'borderColor' => 'rgb(59, 130, 246)',
                    'backgroundColor' => 'rgba(59, 130, 246, 0.1)',
                ],
                [
                    'label' => 'Staff',
                    'data' => $staffData,
                    'borderColor' => 'rgb(168, 85, 247)',
                    'backgroundColor' => 'rgba(168, 85, 247, 0.1)',
                ],
                [
                    'label' => 'Outlets',
                    'data' => $outletsData,
                    'borderColor' => 'rgb(251, 146, 60)',
                    'backgroundColor' => 'rgba(251, 146, 60, 0.1)',
                ],
                [
                    'label' => 'Items',
                    'data' => $itemsData,
                    'borderColor' => 'rgb(236, 72, 153)',
                    'backgroundColor' => 'rgba(236, 72, 153, 0.1)',
                ],
                [
                    'label' => 'POS Devices',
                    'data' => $posDevicesData,
                    'borderColor' => 'rgb(14, 165, 233)',
                    'backgroundColor' => 'rgba(14, 165, 233, 0.1)',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getMetricData(string $model, array $dates, ?array $companyIds, ?string $relationPath): array
    {
        $data = [];
        $isMonthly = in_array($this->filter, ['6months', 'year']);

        foreach ($dates as $date) {
            $query = $model::withoutGlobalScopes();

            if ($isMonthly) {
                // Count for entire month
                $query->whereYear('created_at', $date->year)
                    ->whereMonth('created_at', $date->month);
            } else {
                // Count for specific day
                $query->whereDate('created_at', $date->toDateString());
            }

            // Apply company filtering
            if ($companyIds !== null && $relationPath) {
                if ($relationPath === 'company') {
                    $query->whereIn('company_id', $companyIds);
                } elseif ($relationPath === 'staff.company') {
                    $query->whereHas('staff.company', fn($q) => $q->whereIn('companies.id', $companyIds));
                } elseif ($relationPath === 'category') {
                    $query->whereHas('category', fn($q) => $q->whereIn('company_id', $companyIds));
                } elseif ($relationPath === 'outlet') {
                    $query->whereHas('outlet', fn($q) => $q->whereIn('company_id', $companyIds));
                }
            } elseif ($companyIds !== null && $model === Company::class) {
                $query->whereIn('id', $companyIds);
            }

            $data[] = $query->count();
        }

        return $data;
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getFilters(): ?array
    {
        return [
            'week' => 'Last 7 days',
            'month' => 'Last 30 days',
            '3months' => 'Last 3 months',
            '6months' => 'Last 6 months',
            'year' => 'Last year',
        ];
    }
}
