<?php

namespace App\Filament\Customer\Pages;

use App\Enums\PermissionEnum;
use App\Filament\Customer\Widgets\ReceiptsListTable;
use App\Filament\Customer\Widgets\ReceiptsStats;
use App\Filament\Exports\ReceiptExporter;
use App\Models\Receipt;
use App\Traits\HasDashboardFilter;
use App\Filament\Actions\ReportExportAction;
use Filament\Pages\Dashboard\Concerns\HasFiltersAction;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Url;

class Receipts extends BaseDashboard
{
    use HasDashboardFilter;
    use HasFiltersAction;
    protected static string | \BackedEnum | null $navigationIcon = null;

    protected static string | \UnitEnum | null $navigationGroup = 'Dashboard';

    #[Url]
    public ?array $filters = null;
    protected static ?string $title = "Receipts";
    protected static ?int $navigationSort = 3;

    protected static string $routePath = 'receipts';

    public function mount(): void
    {
        // Initialize filters with session persistence
        $this->initializeFilters();
    }

    public static function getNavigationIcon(): string|Htmlable|null
    {
        return null;
    }

    public static function canAccess(): bool
    {
        return auth()->user()->can(PermissionEnum::ViewSalesReport()->value);
    }

    protected function getHeaderActions(): array
    {

        return [
            ...$this->dashboardFilters(Receipt::class),
            ReportExportAction::make()
                ->exporter(ReceiptExporter::class)
                ->label('Export')
                ->icon('heroicon-o-document-arrow-down')
                ->color('primary')
                ->maxRows(100000)
        ];
    }

    public function getColumns(): int|array
    {
        return 6;
    }

    public function getWidgets(): array
    {
        return [
            ReceiptsStats::class,
            ReceiptsListTable::class,
        ];
    }
}
