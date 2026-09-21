<?php

namespace App\Filament\Customer\Pages;

use App\Enums\PermissionEnum;
use App\Filament\Actions\ReportExportAction;
use App\Filament\Exports\SalesByPaymentTypeExporter;
use App\Models\Receipt;
use App\Filament\Customer\Widgets\SalesByPaymentTypeTable;
use App\Traits\HasDashboardFilter;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersAction;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Url;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesByPaymentType extends BaseDashboard
{
    use HasDashboardFilter;
    use HasFiltersAction;

    protected static ?string $title = "Sales By Payment Type";
    protected static string | \UnitEnum | null $navigationGroup = 'Dashboard';

    protected static string $routePath = 'sales-by-payment-type';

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
                ->exporter(SalesByPaymentTypeExporter::class)
                ->options(fn (): array => ['filterData' => $this->filters ?? []])
                ->icon('heroicon-o-document-arrow-down')
                ->color('primary')
                ->label('Export')
                ->maxRows(100000),
        ];
    }

    public function getWidgets(): array
    {
        return [
            SalesByPaymentTypeTable::class,
        ];
    }

    public function getColumns(): int|array
    {
        return 6;
    }
}
