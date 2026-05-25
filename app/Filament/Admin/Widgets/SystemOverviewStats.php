<?php

namespace App\Filament\Admin\Widgets;

use App\Models\AccessControl;
use App\Models\Company;
use App\Models\Item;
use App\Models\Outlet;
use App\Models\PosDevice;
use App\Models\Receipt;
use App\Models\Staff;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class SystemOverviewStats extends BaseWidget
{
    protected static ?int $sort = 1;

    protected int | array | null $columns = 4;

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

    protected function getStats(): array
    {
        $companyIds = $this->getAccessibleCompanyIds();

        // Get today's sales data
        $todaySalesQuery = Receipt::withoutGlobalScopes()
            ->whereDate('created_at', today());

        if ($companyIds !== null) {
            // Receipt relates to company through outlet
            $todaySalesQuery->whereHas('outlet', fn($q) => $q->whereIn('company_id', $companyIds));
        }

        $todaySales = $todaySalesQuery
            ->selectRaw('COUNT(*) as count, SUM(payable_amount) as revenue')
            ->first();

        // Get total users and recent growth
        $usersQuery = User::withoutGlobalScopes();
        $usersLastWeekQuery = User::withoutGlobalScopes()->where('created_at', '>=', now()->subWeek());

        if ($companyIds !== null) {
            $usersQuery->whereHas('staff.company', fn($q) => $q->whereIn('companies.id', $companyIds));
            $usersLastWeekQuery->whereHas('staff.company', fn($q) => $q->whereIn('companies.id', $companyIds));
        }

        $totalUsers = $usersQuery->count();
        $usersLastWeek = $usersLastWeekQuery->count();

        // Get total staff and active staff
        $staffQuery = Staff::withoutGlobalScopes();
        $activeStaffQuery = Staff::withoutGlobalScopes()->whereNotNull('current_shift_id');

        if ($companyIds !== null) {
            $staffQuery->whereIn('company_id', $companyIds);
            $activeStaffQuery->whereIn('company_id', $companyIds);
        }

        $totalStaff = $staffQuery->count();
        $activeStaff = $activeStaffQuery->count();

        // Get outlets count
        $outletsQuery = Outlet::withoutGlobalScopes();

        if ($companyIds !== null) {
            $outletsQuery->whereIn('company_id', $companyIds);
        }

        $totalOutlets = $outletsQuery->count();

        // Get items count
        $itemsQuery = Item::withoutGlobalScopes();

        if ($companyIds !== null) {
            // Item relates to company through category
            $itemsQuery->whereHas('category', fn($q) => $q->whereIn('company_id', $companyIds));
        }

        $totalItems = $itemsQuery->count();

        // Get POS devices
        $posDevicesQuery = PosDevice::withoutGlobalScopes();
        $activePosDevicesQuery = PosDevice::withoutGlobalScopes()->where('is_active', true);

        if ($companyIds !== null) {
            // PosDevice relates to company through outlet
            $posDevicesQuery->whereHas('outlet', fn($q) => $q->whereIn('company_id', $companyIds));
            $activePosDevicesQuery->whereHas('outlet', fn($q) => $q->whereIn('company_id', $companyIds));
        }

        $totalPosDevices = $posDevicesQuery->count();
        $activePosDevices = $activePosDevicesQuery->count();

        // Get total companies
        $companiesQuery = Company::withoutGlobalScopes();
        $companiesLastWeekQuery = Company::withoutGlobalScopes()->where('created_at', '>=', now()->subWeek());

        if ($companyIds !== null) {
            $companiesQuery->whereIn('id', $companyIds);
            $companiesLastWeekQuery->whereIn('id', $companyIds);
        }

        $totalCompanies = $companiesQuery->count();
        $companiesLastWeek = $companiesLastWeekQuery->count();

        // Get company growth chart data (last 7 days)
        $companyChartData = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $query = Company::withoutGlobalScopes()
                ->whereDate('created_at', $date->toDateString());

            if ($companyIds !== null) {
                $query->whereIn('id', $companyIds);
            }

            $companyChartData[] = $query->count();
        }

        // Get banned companies count
        $bannedCompaniesQuery = Company::withoutGlobalScopes()
            ->whereHas('accessControl', fn($q) => $q->where('is_banned', true));

        if ($companyIds !== null) {
            $bannedCompaniesQuery->whereIn('id', $companyIds);
        }

        $bannedCompanies = $bannedCompaniesQuery->count();

        // Get companies with expired access (is_active but end_date has passed)
        $expiredCompaniesQuery = Company::withoutGlobalScopes()
            ->whereHas(
                'accessControl',
                fn($q) =>
                $q->where('is_active', true)
                    ->where('end_date', '<', now())
            );

        if ($companyIds !== null) {
            $expiredCompaniesQuery->whereIn('id', $companyIds);
        }

        $expiredCompanies = $expiredCompaniesQuery->count();

        // Get companies expiring within 1 month
        $expiringInMonthQuery = Company::withoutGlobalScopes()
            ->whereHas(
                'accessControl',
                fn($q) =>
                $q->where('is_active', true)
                    ->where('end_date', '>=', now())
                    ->where('end_date', '<=', now()->addMonth())
            );

        if ($companyIds !== null) {
            $expiringInMonthQuery->whereIn('id', $companyIds);
        }

        $expiringInMonth = $expiringInMonthQuery->count();

        // Get companies expiring within 7 days
        $expiringIn7DaysQuery = Company::withoutGlobalScopes()
            ->whereHas(
                'accessControl',
                fn($q) =>
                $q->where('is_active', true)
                    ->where('end_date', '>=', now())
                    ->where('end_date', '<=', now()->addDays(7))
            );

        if ($companyIds !== null) {
            $expiringIn7DaysQuery->whereIn('id', $companyIds);
        }

        $expiringIn7Days = $expiringIn7DaysQuery->count();

        return [
            Stat::make('Total Companies', $totalCompanies)
                ->description($companiesLastWeek > 0 ? "+{$companiesLastWeek} this week" : 'No new companies this week')
                ->descriptionIcon($companiesLastWeek > 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-minus')
                ->color($companiesLastWeek > 0 ? 'success' : 'gray')
                ->chart($companyChartData)
                ->icon('heroicon-o-building-office-2'),

            Stat::make('Total Users', $totalUsers)
                ->description($usersLastWeek > 0 ? "+{$usersLastWeek} this week" : 'No new users this week')
                ->descriptionIcon($usersLastWeek > 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-minus')
                ->color($usersLastWeek > 0 ? 'success' : 'gray')
                ->chart([7, 4, 6, 8, 10, 12, $usersLastWeek])
                ->icon('heroicon-o-users'),

            Stat::make('Total Staff', $totalStaff)
                ->description("{$activeStaff} currently on shift")
                ->descriptionIcon('heroicon-m-clock')
                ->color($activeStaff > 0 ? 'success' : 'warning')
                ->icon('heroicon-o-identification'),

            Stat::make('Today\'s Sales', number_format($todaySales->count ?? 0))
                ->description('RM ' . number_format($todaySales->revenue ?? 0, 2))
                ->descriptionIcon('heroicon-m-banknotes')
                ->color($todaySales->count > 0 ? 'success' : 'gray')
                ->icon('heroicon-o-shopping-cart'),

            Stat::make('Active Outlets', $totalOutlets)
                ->description($totalOutlets === 1 ? '1 outlet' : "{$totalOutlets} outlets total")
                ->descriptionIcon('heroicon-m-building-storefront')
                ->color('info')
                ->icon('heroicon-o-building-office'),

            Stat::make('Total Items', number_format($totalItems))
                ->description('In catalog')
                ->descriptionIcon('heroicon-m-cube')
                ->color('primary')
                ->icon('heroicon-o-shopping-bag'),

            Stat::make('POS Devices', $totalPosDevices)
                ->description("{$activePosDevices} active devices")
                ->descriptionIcon('heroicon-m-signal')
                ->color($activePosDevices > 0 ? 'success' : 'warning')
                ->icon('heroicon-o-computer-desktop'),

            Stat::make('Banned Companies', $bannedCompanies)
                ->description($bannedCompanies === 1 ? '1 company banned' : "{$bannedCompanies} companies banned")
                ->descriptionIcon('heroicon-m-x-circle')
                ->color('danger')
                ->icon('heroicon-o-no-symbol'),

            Stat::make('Expired Access', $expiredCompanies)
                ->description($expiredCompanies === 1 ? '1 company expired' : "{$expiredCompanies} companies expired")
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('warning')
                ->icon('heroicon-o-clock'),

            Stat::make('Expiring in 1 Month', $expiringInMonth)
                ->description($expiringInMonth === 1 ? '1 company expiring soon' : "{$expiringInMonth} companies expiring soon")
                ->descriptionIcon('heroicon-m-calendar')
                ->color($expiringInMonth > 0 ? 'warning' : 'gray')
                ->icon('heroicon-o-calendar-days'),

            Stat::make('Expiring in 7 Days', $expiringIn7Days)
                ->description($expiringIn7Days === 1 ? '1 company expiring very soon' : "{$expiringIn7Days} companies expiring very soon")
                ->descriptionIcon('heroicon-m-bell-alert')
                ->color($expiringIn7Days > 0 ? 'danger' : 'gray')
                ->icon('heroicon-o-bell-alert'),
        ];
    }
}
