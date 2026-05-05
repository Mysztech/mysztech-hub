<?php

namespace App\Filament\Customer\Pages;

use App\Enums\PermissionEnum;
use App\Filament\Customer\Widgets\SalesSummaryChart;
use App\Filament\Customer\Widgets\SalesSummaryStatsOverview;
use App\Filament\Customer\Widgets\SalesSummaryTable;
use App\Models\Receipt;
use App\Traits\HasDashboardFilter;
use Filament\Pages\Dashboard\Concerns\HasFiltersAction;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Url;

class SalesSummary extends BaseDashboard
{
    use HasDashboardFilter;
    use HasFiltersAction;
    protected static string | \BackedEnum | null $navigationIcon = null;

    protected static string | \UnitEnum | null $navigationGroup = 'Dashboard';

    #[Url]
    public ?array $filters = null;
    protected static ?string $title = "Sales Summary";
    protected static ?int $navigationSort = -99;
    protected static string $routePath = '/dashboard';

    public static function getNavigationIcon(): string|Htmlable|null
    {
        return null;
    }

    public static function canAccess(): bool
    {
        return auth()->user()->can(PermissionEnum::ViewSalesReport()->value);
    }

    public function mount(): void
    {
        //parent::mount();

        // Initialize filters with session persistence
        $this->initializeFilters();
    }

    protected function getHeaderActions(): array
    {
        // return [];
        return $this->dashboardFilters(Receipt::class);
    }

    public function getColumns(): int|array
    {
        return 6;
    }

    public function getWidgets(): array
    {
        return [
            SalesSummaryStatsOverview::class,
            SalesSummaryChart::class,
            SalesSummaryTable::class,
        ];
    }
}
