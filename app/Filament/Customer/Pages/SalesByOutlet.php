<?php

namespace App\Filament\Customer\Pages;

use App\Enums\PermissionEnum;
use App\Enums\ReceiptStatusEnum;
use App\Filament\Exports\SalesByOutletExporter;
use App\Models\Outlet;
use App\Traits\HasDashboardFilter;
use Carbon\Carbon;
use Filament\Actions\ExportAction;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

class SalesByOutlet extends Page implements HasForms, HasTable
{
    use HasDashboardFilter;
    use InteractsWithForms;
    use InteractsWithTable;

    protected string $view = 'filament.customer.pages.sales-by-outlet';

    protected static string|\UnitEnum|null $navigationGroup = 'Dashboard';

    protected static ?string $navigationLabel = 'Sales By Outlet';

    protected static ?string $title = 'Sales By Outlet';

    protected static ?string $slug = 'sales-by-outlet';

    public ?array $data = [];

    #[Url]
    public ?array $filters = null;

    public function mount(): void
    {
        $this->form->fill();
        $this->initializeFilters();
    }

    public static function canAccess(): bool
    {
        return auth()->user()->can(PermissionEnum::ViewSalesReport()->value);
    }

    protected function getHeaderActions(): array
    {
        return [
            ...$this->dashboardFilters(Outlet::class),
            ExportAction::make()
                ->exporter(SalesByOutletExporter::class)
                ->icon('heroicon-o-document-arrow-down')
                ->color('primary')
                ->label('Export')
                ->maxRows(100000),
        ];
    }

    public static function generateQuery(?array $filterData = null): Builder
    {
        $filterData = $filterData ?? [];
        $query = Outlet::query();

        $startDate = now()->startOfDay();
        $endDate = now()->endOfDay();

        if (! empty($filterData['filterYear'])) {
            $year = (int) $filterData['filterYear'];
            $startDate = Carbon::createFromDate($year, 1, 1)->startOfDay();
            $endDate = Carbon::createFromDate($year, 12, 31)->endOfDay();
        }

        if (! empty($filterData['filterPeriod'])) {
            [$start, $end] = explode(' - ', $filterData['filterPeriod']);
            $startDate = Carbon::createFromFormat('d/m/Y', trim($start))->startOfDay();
            $endDate = Carbon::createFromFormat('d/m/Y', trim($end))->endOfDay();
        }

        $baseReceiptQuery = function (Builder $query) use ($filterData, $startDate, $endDate): Builder {
            $query->whereBetween('created_at', [$startDate, $endDate]);

            if (! empty($filterData['filterFromHour'])) {
                $query->whereRaw('TIME(created_at) >= ?', [Carbon::parse($filterData['filterFromHour'])->format('H:i:s')]);
            }

            if (! empty($filterData['filterToHour'])) {
                $query->whereRaw('TIME(created_at) <= ?', [Carbon::parse($filterData['filterToHour'])->format('H:i:s')]);
            }

            if ($ids = self::normalizeIds($filterData['filterStaff'] ?? null)) {
                $query->whereIn('staff_id', $ids);
            }

            if ($ids = self::normalizeIds($filterData['filterOutlet'] ?? null)) {
                $query->whereIn('outlet_id', $ids);
            }

            if ($ids = self::normalizeIds($filterData['filterOrderOption'] ?? null)) {
                $query->whereIn('order_option_id', $ids);
            }

            if ($ids = self::normalizeIds($filterData['filterPosDevice'] ?? null)) {
                $query->whereIn('pos_device_id', $ids);
            }

            if ($ids = self::normalizeIds($filterData['filterCustomer'] ?? null)) {
                $query->whereIn('customer_id', $ids);
            }

            return $query;
        };

        $query->withSum([
            'receipts as gross_sale_amount' => fn (Builder $query) => $baseReceiptQuery($query)
                ->where('receipt_status', ReceiptStatusEnum::Normal()->value),
        ], 'gross_sale');

        $query->withSum([
            'receipts as refund_amount' => fn (Builder $query) => $baseReceiptQuery($query)
                ->where('receipt_status', ReceiptStatusEnum::Refunded()->value),
        ], 'payable_amount');

        $query->withSum([
            'receipts as discount_amount' => fn (Builder $query) => $baseReceiptQuery($query)
                ->where('receipt_status', ReceiptStatusEnum::Normal()->value),
        ], 'total_discount');

        $query->withSum([
            'receipts as tax_amount' => fn (Builder $query) => $baseReceiptQuery($query)
                ->where('receipt_status', ReceiptStatusEnum::Normal()->value),
        ], 'total_taxes');

        $query->withSum([
            'receipts as net_sale_amount' => fn (Builder $query) => $baseReceiptQuery($query)
                ->where('receipt_status', ReceiptStatusEnum::Normal()->value),
        ], 'net_sale');

        $query->withSum([
            'receipts as payable_amount' => fn (Builder $query) => $baseReceiptQuery($query)
                ->where('receipt_status', ReceiptStatusEnum::Normal()->value),
        ], 'payable_amount');

        $query->withCount([
            'receipts as receipts_count' => fn (Builder $query) => $baseReceiptQuery($query)
                ->whereIn('receipt_status', [
                    ReceiptStatusEnum::Normal()->value,
                    ReceiptStatusEnum::Refunded()->value,
                ]),
        ]);

        if ($outletIds = self::normalizeIds($filterData['filterOutlet'] ?? null)) {
            $query->whereKey($outletIds);
        }

        return $query->orderByDesc('gross_sale_amount');
    }

    public function table(Table $table): Table
    {
        return $table
            ->poll('5s')
            ->query(self::generateQuery($this->filters))
            ->columns([
                TextColumn::make('name')
                    ->label('Outlet')
                    ->searchable(),

                ...self::salesColumns(),
            ]);
    }

    /**
     * @return array<int, TextColumn>
     */
    private static function salesColumns(): array
    {
        return [
            TextColumn::make('gross_sale_amount')
                ->toggleable()
                ->label('Gross Sales')
                ->numeric(decimalPlaces: 2, decimalSeparator: '.', thousandsSeparator: ',')
                ->default(0),

            TextColumn::make('refund_amount')
                ->toggleable()
                ->label('Refunds')
                ->numeric(decimalPlaces: 2, decimalSeparator: '.', thousandsSeparator: ',')
                ->default(0),

            TextColumn::make('discount_amount')
                ->toggleable()
                ->label('Discounts')
                ->numeric(decimalPlaces: 2, decimalSeparator: '.', thousandsSeparator: ',')
                ->default(0),

            TextColumn::make('net_sale_amount')
                ->toggleable()
                ->label('Net Sales')
                ->numeric(decimalPlaces: 2, decimalSeparator: '.', thousandsSeparator: ',')
                ->default(0),

            TextColumn::make('tax_amount')
                ->toggleable()
                ->label('Taxes')
                ->numeric(decimalPlaces: 2, decimalSeparator: '.', thousandsSeparator: ',')
                ->default(0),

            TextColumn::make('payable_amount')
                ->toggleable()
                ->label('Payable Amount')
                ->numeric(decimalPlaces: 2, decimalSeparator: '.', thousandsSeparator: ',')
                ->default(0),

            TextColumn::make('receipts_count')
                ->toggleable()
                ->label('Total Receipt')
                ->default(0),
        ];
    }

    /**
     * @return array<int, mixed>
     */
    private static function normalizeIds(mixed $value): array
    {
        if (empty($value)) {
            return [];
        }

        return array_values(is_array($value) ? $value : [$value]);
    }
}
