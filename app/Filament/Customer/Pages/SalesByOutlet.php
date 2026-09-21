<?php

namespace App\Filament\Customer\Pages;

use App\Enums\PermissionEnum;
use App\Enums\ReceiptStatusEnum;
use App\Filament\Exports\SalesByOutletExporter;
use App\Models\Outlet;
use App\Models\Receipt;
use App\Traits\HasDashboardFilter;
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
use Illuminate\Database\Query\JoinClause;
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
            ReportExportAction::make()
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

        // Aggregate the filtered receipts once, rather than running an aggregate
        // subquery for every outlet and every displayed total.
        $receiptTotals = Receipt::query()
            ->whereBetween('created_at', [$startDate, $endDate]);

        if (! empty($filterData['filterFromHour'])) {
            $receiptTotals->whereRaw('created_at::time >= ?', [Carbon::parse($filterData['filterFromHour'])->format('H:i:s')]);
        }

        if (! empty($filterData['filterToHour'])) {
            $receiptTotals->whereRaw('created_at::time <= ?', [Carbon::parse($filterData['filterToHour'])->format('H:i:s')]);
        }

        if ($ids = self::normalizeIds($filterData['filterStaff'] ?? null)) {
            $receiptTotals->whereIn('staff_id', $ids);
        }

        if ($ids = self::normalizeIds($filterData['filterOutlet'] ?? null)) {
            $receiptTotals->whereIn('outlet_id', $ids);
        }

        if ($ids = self::normalizeIds($filterData['filterOrderOption'] ?? null)) {
            $receiptTotals->whereIn('order_option_id', $ids);
        }

        if ($ids = self::normalizeIds($filterData['filterPosDevice'] ?? null)) {
            $receiptTotals->whereIn('pos_device_id', $ids);
        }

        if ($ids = self::normalizeIds($filterData['filterCustomer'] ?? null)) {
            $receiptTotals->whereIn('customer_id', $ids);
        }

        // receipt_status is a varchar column on Postgres (enum() migrates to
        // varchar + check constraint there, unlike MySQL's native ENUM type).
        // Postgres has no `character varying = integer` operator, and under
        // this connection's emulated prepares an int binding is embedded as
        // an unquoted numeric literal, so the raw SQL below needs a string
        // to compare against -- MySQL's enum coerced the int silently, which
        // is why this only surfaced after the move to Postgres.
        $normalStatus = (string) ReceiptStatusEnum::Normal()->value;
        $refundedStatus = (string) ReceiptStatusEnum::Refunded()->value;

        $receiptTotals
            ->select('outlet_id')
            ->selectRaw('SUM(CASE WHEN receipt_status = ? THEN gross_sale ELSE 0 END) as gross_sale_amount', [$normalStatus])
            ->selectRaw('SUM(CASE WHEN receipt_status = ? THEN payable_amount ELSE 0 END) as refund_amount', [$refundedStatus])
            ->selectRaw('SUM(CASE WHEN receipt_status = ? THEN total_discount ELSE 0 END) as discount_amount', [$normalStatus])
            ->selectRaw('SUM(CASE WHEN receipt_status = ? THEN total_taxes ELSE 0 END) as tax_amount', [$normalStatus])
            ->selectRaw('SUM(CASE WHEN receipt_status = ? THEN net_sale ELSE 0 END) as net_sale_amount', [$normalStatus])
            ->selectRaw('SUM(CASE WHEN receipt_status = ? THEN payable_amount ELSE 0 END) as payable_amount', [$normalStatus])
            ->selectRaw('SUM(CASE WHEN receipt_status IN (?, ?) THEN 1 ELSE 0 END) as receipts_count', [$normalStatus, $refundedStatus])
            ->groupBy('outlet_id');

        $query = Outlet::query()
            ->leftJoinSub($receiptTotals, 'receipt_totals', function (JoinClause $join): void {
                $join->on('outlets.id', '=', 'receipt_totals.outlet_id');
            })
            ->select('outlets.*')
            ->selectRaw('COALESCE(receipt_totals.gross_sale_amount, 0) as gross_sale_amount')
            ->selectRaw('COALESCE(receipt_totals.refund_amount, 0) as refund_amount')
            ->selectRaw('COALESCE(receipt_totals.discount_amount, 0) as discount_amount')
            ->selectRaw('COALESCE(receipt_totals.tax_amount, 0) as tax_amount')
            ->selectRaw('COALESCE(receipt_totals.net_sale_amount, 0) as net_sale_amount')
            ->selectRaw('COALESCE(receipt_totals.payable_amount, 0) as payable_amount')
            ->selectRaw('COALESCE(receipt_totals.receipts_count, 0) as receipts_count');

        if ($outletIds = self::normalizeIds($filterData['filterOutlet'] ?? null)) {
            $query->whereKey($outletIds);
        }

        return $query->orderByDesc('gross_sale_amount');
    }

    public function table(Table $table): Table
    {
        return $table
            ->poll('30s')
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
