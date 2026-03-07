<?php

namespace App\Filament\Admin\Widgets;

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

    protected function getStats(): array
    {
        // Get today's sales data
        $todaySales = Receipt::withoutGlobalScopes()
            ->whereDate('created_at', today())
            ->selectRaw('COUNT(*) as count, SUM(payable_amount) as revenue')
            ->first();

        // Get total users and recent growth
        $totalUsers = User::withoutGlobalScopes()->count();
        $usersLastWeek = User::withoutGlobalScopes()->where('created_at', '>=', now()->subWeek())->count();

        // Get total staff and active staff
        $totalStaff = Staff::withoutGlobalScopes()->count();
        $activeStaff = Staff::withoutGlobalScopes()->whereNotNull('current_shift_id')->count();

        // Get outlets count
        $totalOutlets = Outlet::withoutGlobalScopes()->count();

        // Get items count
        $totalItems = Item::withoutGlobalScopes()->count();

        // Get POS devices
        $activePosDevices = PosDevice::withoutGlobalScopes()->where('is_active', true)->count();
        $totalPosDevices = PosDevice::withoutGlobalScopes()->count();

        return [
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
        ];
    }
}
