<?php

namespace App\Filament\Customer\Pages;

use App\Enums\PermissionEnum;
use App\Enums\ReceiptStatusEnum;
use App\Filament\Exports\SalesByStaffExporter;
use App\Models\Outlet;
use App\Models\Staff;
use App\Traits\HasDashboardFilter;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Carbon\Carbon;
use App\Filament\Actions\ReportExportAction;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

class SalesByEmployee extends Page implements HasForms, HasTable
{
    use HasDashboardFilter;
    use InteractsWithForms;
    use InteractsWithTable;
    // use HasPageShield;

    // protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected string $view = 'filament.customer.pages.sales-by-employee';

    protected static string|\UnitEnum|null $navigationGroup = 'Dashboard';

    protected static ?string $navigationLabel = 'Sales By Staff';

    protected static ?string $title = 'Sales By Staff';

    protected static ?string $slug = 'sales-by-staff';

    protected ?string $heading = null;

    public ?array $data = [];

    #[Url]
    public ?array $filters = null;

    public static function canAccess(): bool
    {
        return auth()->user()->can(PermissionEnum::ViewSalesReport()->value);
    }

    public function mount(): void
    {
        $this->form->fill();

        // Initialize filters with session persistence
        $this->initializeFilters();
    }

    protected function getHeaderActions(): array
    {
        return [
            ...$this->dashboardFilters(Staff::class),
            ReportExportAction::make()
                ->exporter(SalesByStaffExporter::class)
                ->icon('heroicon-o-document-arrow-down')
                ->color('primary')
                ->label('Export')
                ->maxRows(100000),
        ];
    }

    public static function generateQuery($filterData)
    {

        $query = Staff::query();

        // Default date range to today if not set
        $startDate = now()->startOfDay();
        $endDate = now()->endOfDay();

        // If filterYear is set, ensure the date range covers the entire year
        if (isset($filterData['filterYear']) && ! empty($filterData['filterYear'])) {
            $year = (int) $filterData['filterYear'];
            $startDate = Carbon::createFromDate($year, 1, 1)->startOfDay();
            $endDate = Carbon::createFromDate($year, 12, 31)->endOfDay();
        }

        // Apply date range filter if set
        if (isset($filterData['filterPeriod']) && ! empty($filterData['filterPeriod'])) {
            // Handle string format: "01/01/2025 - 31/12/2025"
            [$start, $end] = explode(' - ', $filterData['filterPeriod']);
            $startDate = Carbon::createFromFormat('d/m/Y', trim($start))->startOfDay();
            $endDate = Carbon::createFromFormat('d/m/Y', trim($end))->endOfDay();
        }

        // Build a base receipt query with common filters
        $baseReceiptQuery = function ($query) use ($filterData, $startDate, $endDate) {
            $query->whereBetween('created_at', [$startDate, $endDate]);

            // Apply time filters if set
            if (! empty($filterData['filterFromHour'])) {
                $fromTime = Carbon::parse($filterData['filterFromHour'])->format('H:i:s');
                $query->whereRaw('created_at::time >= ?', [$fromTime]);
            }

            if (! empty($filterData['filterToHour'])) {
                $toTime = Carbon::parse($filterData['filterToHour'])->format('H:i:s');
                $query->whereRaw('created_at::time <= ?', [$toTime]);
            }

            // Apply staff filter if set
            if (isset($filterData['filterStaff']) && ! empty($filterData['filterStaff'])) {
                $staffIds = array_values($filterData['filterStaff']);
                $query->whereIn('staff_id', $staffIds);
            }

            // Apply outlet filter if set
            if (isset($filterData['filterOutlet']) && ! empty($filterData['filterOutlet'])) {
                $outletIds = is_array($filterData['filterOutlet']) ? array_values($filterData['filterOutlet']) : [$filterData['filterOutlet']];
                $query->whereIn('outlet_id', $outletIds);
            }

            // Apply order option filter if set
            if (isset($filterData['filterOrderOption']) && ! empty($filterData['filterOrderOption'])) {
                $ids = is_array($filterData['filterOrderOption']) ? array_values($filterData['filterOrderOption']) : [$filterData['filterOrderOption']];
                $query->whereIn('order_option_id', $ids);
            }

            // Apply pos device filter if set
            if (isset($filterData['filterPosDevice']) && ! empty($filterData['filterPosDevice'])) {
                $ids = is_array($filterData['filterPosDevice']) ? array_values($filterData['filterPosDevice']) : [$filterData['filterPosDevice']];
                $query->whereIn('pos_device_id', $ids);
            }

            // Apply customer filter if set
            if (isset($filterData['filterCustomer']) && ! empty($filterData['filterCustomer'])) {
                $ids = is_array($filterData['filterCustomer']) ? array_values($filterData['filterCustomer']) : [$filterData['filterCustomer']];
                $query->whereIn('customer_id', $ids);
            }

            return $query;
        };

        // Cast to string: receipt_status is varchar on Postgres (enum()
        // migrates to varchar + check constraint there), which has no
        // `= integer` operator.
        $normalStatus = (string) ReceiptStatusEnum::Normal()->value;
        $refundedStatus = (string) ReceiptStatusEnum::Refunded()->value;

        // gross sale amount
        $query->withSum([
            'receipts as gross_sale_amount' => function (Builder $query) use ($baseReceiptQuery, $normalStatus) {
                $baseReceiptQuery($query)->where('receipt_status', $normalStatus);
            },
        ], 'gross_sale');

        // refund amount
        $query->withSum([
            'receipts as refund_amount' => function (Builder $query) use ($baseReceiptQuery, $refundedStatus) {
                $baseReceiptQuery($query)->where('receipt_status', $refundedStatus);
            },
        ], 'payable_amount');

        // discount amount
        $query->withSum([
            'receipts as discount_amount' => function (Builder $query) use ($baseReceiptQuery, $normalStatus) {
                $baseReceiptQuery($query)->where('receipt_status', $normalStatus);
            },
        ], 'total_discount');

        // tax amount
        $query->withSum([
            'receipts as tax_amount' => function (Builder $query) use ($baseReceiptQuery, $normalStatus) {
                $baseReceiptQuery($query)->where('receipt_status', $normalStatus);
            },
        ], 'total_taxes');

        // net_sale_amount
        $query->withSum([
            'receipts as net_sale_amount' => function (Builder $query) use ($baseReceiptQuery, $normalStatus) {
                $baseReceiptQuery($query)->where('receipt_status', $normalStatus);
            },
        ], 'net_sale');

        // payable_amount
        $query->withSum([
            'receipts as payable_amount' => function (Builder $query) use ($baseReceiptQuery, $normalStatus) {
                $baseReceiptQuery($query)->where('receipt_status', $normalStatus);
            },
        ], 'payable_amount');

        // receipt count
        $query->withCount([
            'receipts as receipts_count' => function (Builder $query) use ($baseReceiptQuery, $normalStatus, $refundedStatus) {
                $baseReceiptQuery($query)->where('receipt_status', $normalStatus)
                    ->orWhere('receipt_status', $refundedStatus);
            },
        ]);

        // Apply outlet filter to staff
        if (isset($filterData['filterOutlet']) && ! empty($filterData['filterOutlet'])) {
            $outletIds = is_array($filterData['filterOutlet']) ? array_values($filterData['filterOutlet']) : [$filterData['filterOutlet']];
            $query->whereHas('outlets', fn ($q) => $q->whereIn('outlets.id', $outletIds));
        }

        // Apply staff filter to staff
        if (isset($filterData['filterStaff']) && ! empty($filterData['filterStaff'])) {
            $staffs = is_array($filterData['filterStaff']) ? array_values($filterData['filterStaff']) : [$filterData['filterStaff']];
            $query->whereIn('id', $staffs);
        }

        return $query->orderByDesc('gross_sale_amount');
    }

    private function queryData()
    {
        // Use filters from page
        $filterData = $this->filters ?? [];

        return self::generateQuery($filterData);
    }

    public function table(Table $table): Table
    {
        return $table
            ->poll('5s')
            ->query($this->queryData())
            ->columns([
                TextColumn::make('user.name')
                    ->label('Staff')
                    ->searchable(),
                TextColumn::make('gross_sale_amount')
                    ->toggleable()
                    ->label('Gross Sales')
                    ->default(0),

                TextColumn::make('refund_amount')
                    ->toggleable()
                    ->label('Refunds')->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    )->default(0),

                TextColumn::make('discount_amount')
                    ->toggleable()
                    ->label('Discounts')->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    )->default(0),

                TextColumn::make('net_sale_amount')
                    ->toggleable()
                    ->label('Net Sales')->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    )->default(0),

                TextColumn::make('tax_amount')
                    ->toggleable()
                    ->label('Taxes')->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    )->default(0),

                TextColumn::make('payable_amount')
                    ->toggleable()
                    ->label('Payable Amount')->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    )->default(0),

                TextColumn::make('receipts_count')
                    ->label('Total Receipt')->toggleable()->default(0),
            ])
            ->recordActions([
                // ...
            ])
            ->toolbarActions([
                // ...
            ]);
    }
}
