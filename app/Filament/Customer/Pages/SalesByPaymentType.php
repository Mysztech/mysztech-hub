<?php

namespace App\Filament\Customer\Pages;

use App\Enums\PermissionEnum;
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
            Action::make('export')
                ->label('Export')
                ->icon('heroicon-o-document-arrow-down')
                ->color('primary')
                ->action(function () {
                    $filterData = $this->filters ?? [];
                    $records = SalesByPaymentTypeTable::generateQuery($filterData);

                    return response()->streamDownload(function () use ($records) {
                        $handle = fopen('php://output', 'w');
                        
                        // Write CSV header
                        fputcsv($handle, [
                            'Payment type',
                            'Payment transactions',
                            'Payment amount',
                            'Refund transactions',
                            'Refund amount',
                            'Net amount',
                        ]);

                        // Write data rows
                        foreach ($records as $record) {
                            fputcsv($handle, [
                                $record['name'] ?? '',
                                $record['payment_transactions'] ?? 0,
                                number_format($record['payment_amount'] ?? 0, 2, '.', ''),
                                $record['refund_transactions'] ?? 0,
                                number_format($record['refund_amount'] ?? 0, 2, '.', ''),
                                number_format($record['net_amount'] ?? 0, 2, '.', ''),
                            ]);
                        }

                        fclose($handle);
                    }, 'sales-by-payment-type-' . now()->format('Y-m-d') . '.csv', [
                        'Content-Type' => 'text/csv',
                    ]);
                }),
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
