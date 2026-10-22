<?php

namespace App\Filament\Customer\Pages;

use App\Enums\PermissionEnum;
use App\Enums\ReceiptStatusEnum;
use App\Models\Category;
use App\Traits\HasDashboardFilter;
use Carbon\Carbon;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

class SalesByCategory extends Page implements HasForms, HasTable
{
    use HasDashboardFilter;

    // use HasFiltersAction;
    use InteractsWithForms;
    use InteractsWithTable;

    protected string $view = 'filament.customer.pages.sales-by-category';

    protected static string|\UnitEnum|null $navigationGroup = 'Dashboard';

    public ?array $data = [];

    #[Url]
    public ?array $filters = null;

    public function mount(): void
    {
        $this->form->fill();

        // Initialize filters with session persistence
        $this->initializeFilters();
    }

    public static function canAccess(): bool
    {
        return auth()->user()->can(PermissionEnum::ViewSalesReport()->value);
    }

    protected function getHeaderActions(): array
    {
        return [
            ...$this->dashboardFilters(Category::class),
        ];
    }

    public static function generateQuery($filterData)
    {

        $query = Category::query();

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
        $baseReceiptItemQuery = function ($query) use ($filterData, $startDate, $endDate) {
            // A cancelled receipt keeps its items, so they must be left out here
            // or they keep counting towards the category totals.
            SalesByItem::excludeCancelledReceipts($query);

            $query->whereBetween('created_at', [$startDate, $endDate]);

            // Apply time filters if set
            if (! empty($filterData['filterFromHour'])) {
                $fromTime = Carbon::parse($filterData['filterFromHour'])->format('H:i:s');
                $query->whereRaw('TIME(created_at) >= ?', [$fromTime]);
            }

            if (! empty($filterData['filterToHour'])) {
                $toTime = Carbon::parse($filterData['filterToHour'])->format('H:i:s');
                $query->whereRaw('TIME(created_at) <= ?', [$toTime]);
            }

            // Apply staff filter if set
            if (isset($filterData['filterStaff']) && ! empty($filterData['filterStaff'])) {
                $staffIds = array_values($filterData['filterStaff']);
                $query->whereHas('receipt', fn ($q) => $q->whereIn('staff_id', $staffIds));
            }

            // Apply outlet filter if set
            if (isset($filterData['filterOutlet']) && ! empty($filterData['filterOutlet'])) {
                $outletIds = is_array($filterData['filterOutlet']) ? array_values($filterData['filterOutlet']) : [$filterData['filterOutlet']];
                $query->whereHas('receipt', fn ($q) => $q->whereIn('outlet_id', $outletIds));
            }

            // Apply order option filter if set
            if (isset($filterData['filterOrderOption']) && ! empty($filterData['filterOrderOption'])) {
                $ids = is_array($filterData['filterOrderOption']) ? array_values($filterData['filterOrderOption']) : [$filterData['filterOrderOption']];
                $query->whereHas('receipt', fn ($q) => $q->whereIn('order_option_id', $ids));
            }

            // Apply outlet filter if set
            if (isset($filterData['filterPosDevice']) && ! empty($filterData['filterPosDevice'])) {
                $ids = is_array($filterData['filterPosDevice']) ? array_values($filterData['filterPosDevice']) : [$filterData['filterPosDevice']];
                $query->whereHas('receipt', fn ($q) => $q->whereIn('pos_device_id', $ids));
            }

            // Apply customer filter if set
            if (isset($filterData['filterCustomer']) && ! empty($filterData['filterCustomer'])) {
                $ids = is_array($filterData['filterCustomer']) ? array_values($filterData['filterCustomer']) : [$filterData['filterCustomer']];
                $query->whereHas('receipt', fn ($q) => $q->whereIn('customer_id', $ids));
            }

            return $query;
        };

        // gross sale amount
        $query->withSum([
            'receiptItems as gross_sale_amount' => function (Builder $query) use ($baseReceiptItemQuery) {
                $baseReceiptItemQuery($query)->where('is_refunded', false);
            },
        ], 'gross_amount');

        // refund amount
        $query->withSum([
            'receiptItems as refund_amount' => function (Builder $query) use ($baseReceiptItemQuery) {
                $baseReceiptItemQuery($query)->where('is_refunded', true);
            },
        ], 'price');

        // discount amount
        $query->withSum([
            'receiptItems as discount_amount' => function (Builder $query) use ($baseReceiptItemQuery) {
                $baseReceiptItemQuery($query)->where('is_refunded', false);
            },
        ], 'total_discount');

        // tax amount
        $query->withSum([
            'receiptItems as tax_amount' => function (Builder $query) use ($baseReceiptItemQuery) {
                $baseReceiptItemQuery($query)->where('is_refunded', false);
            },
        ], 'total_tax');

        // net_sale_amount
        $query->withSum([
            'receiptItems as net_sale_amount' => function (Builder $query) use ($baseReceiptItemQuery) {
                $baseReceiptItemQuery($query)->where('is_refunded', false);
            },
        ], 'net_sale');

        // Apply outlet filter to category
        if (isset($filterData['filterOutlet']) && ! empty($filterData['filterOutlet'])) {
            $outletIds = is_array($filterData['filterOutlet']) ? array_values($filterData['filterOutlet']) : [$filterData['filterOutlet']];
            $query->whereHas('receiptItems', fn ($q) => $q->whereHas('receipt', fn ($q) => $q
                ->whereIn('outlet_id', $outletIds)
                ->where('receipt_status', '!=', (string) ReceiptStatusEnum::Cancelled()->value)));
        }

        // Top-selling category first. A category with no sales in the period has a
        // NULL sum, which PostgreSQL sorts above every number on DESC, so push it last.
        return $query
            ->orderByRaw('gross_sale_amount DESC NULLS LAST')
            ->orderBy('name');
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
                TextColumn::make('name')
                    ->label('Category')
                    ->searchable(),

                TextColumn::make('gross_sale_amount')
                    ->toggleable()
                    ->label('Gross Sales')
                    ->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    )->default(0),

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

            ])
            ->recordActions([
                // ...
            ])
            ->toolbarActions([
                // ...
            ]);
    }
}
