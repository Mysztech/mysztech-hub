<?php

namespace App\Filament\Customer\Pages;

use App\Enums\PermissionEnum;
use App\Models\Receipt;
use App\Filament\Customer\Widgets\SalesByPaymentTypeTable;
use App\Filament\Customer\Widgets\SalesByTaxTable;
use App\Filament\Exports\SalesByPaymentTypeExporter;
use App\Filament\Exports\SalesByTaxExporter;
use App\Traits\HasDashboardFilter;
use App\Filament\Actions\ReportExportAction;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersAction;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Url;

class SalesByTax extends BaseDashboard
{
    use HasDashboardFilter;
    use HasFiltersAction;

    protected static ?string $title = "Sales By Tax";
    protected static string | \UnitEnum | null $navigationGroup = 'Dashboard';

    protected static string $routePath = 'sales-by-tax';

    #[Url]
    public ?array $filters = null;
    public ?array $data = [];

    public static function getNavigationIcon(): string | Htmlable | null
    {
        return null;
    }

    public function mount(): void
    {
        // Initialize filters with session persistence
        $this->initializeFilters();

        // Set the data for the form
        $this->data = $this->filters;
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
                ->exporter(SalesByTaxExporter::class)
                ->options(function () {
                    // Get current filter data when export is triggered
                    return [
                        'filterData' => session()->get(static::getSharedFiltersSessionKey())
                    ];
                })
                ->icon('heroicon-o-document-arrow-down')
                ->color('primary')
                ->label('Export')
                ->modalHeading('Export Taxes')
                ->maxRows(100000),
        ];
    }

    public function getWidgets(): array
    {
        return [
            SalesByTaxTable::class,
        ];
    }

    public function getColumns(): int|array
    {
        return 6;
    }
}
