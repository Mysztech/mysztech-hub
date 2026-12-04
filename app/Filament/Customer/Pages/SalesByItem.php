<?php

namespace App\Filament\Customer\Pages;

use App\Enums\PermissionEnum;
use App\Enums\ReceiptStatusEnum;
use App\Models\Item;
use App\Models\ReceiptItem;
use App\Support\HourWindow;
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

class SalesByItem extends Page implements HasForms, HasTable
{
    use HasDashboardFilter;
    use InteractsWithForms;
    use InteractsWithTable;
    // protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected string $view = 'filament.customer.pages.sales-by-item';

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
            ...$this->dashboardFilters(Item::class),
        ];
    }

    private static function parseFilters(?array $filterData = null): array
    {
        $filterData = $filterData ?? [];

        $yearFilter = $filterData['filterYear'] ?? null;
        $periodFilter = $filterData['filterPeriod'] ?? null;
        $fromHrFilter = $filterData['filterFromHour'] ?? null;
        $toHrFilter = $filterData['filterToHour'] ?? null;
        $outletFilter = isset($filterData['filterOutlet']) && ! empty($filterData['filterOutlet']) ? $filterData['filterOutlet'] : null;
        $staffFilter = isset($filterData['filterStaff']) && ! empty($filterData['filterStaff']) ? $filterData['filterStaff'] : null;
        $orderOptionFilter = isset($filterData['filterOrderOption']) && ! empty($filterData['filterOrderOption']) ? $filterData['filterOrderOption'] : null;
        $posDeviceFilter = isset($filterData['filterPosDevice']) && ! empty($filterData['filterPosDevice']) ? $filterData['filterPosDevice'] : null;

        if (! isset($filterData['filterYear']) && ! isset($filterData['filterPeriod'])) {
            $yearFilter = Carbon::now()->year;
        }

        $periodStart = null;
        $periodEnd = null;
        if ($periodFilter != null) {
            $period = explode(' - ', $filterData['filterPeriod']);
            $periodStart = str_replace('/', '-', $period[0]);
            $periodEnd = str_replace('/', '-', $period[1]);
        }

        return compact(
            'yearFilter',
            'periodFilter',
            'fromHrFilter',
            'toHrFilter',
            'outletFilter',
            'staffFilter',
            'orderOptionFilter',
            'posDeviceFilter',
            'periodStart',
            'periodEnd'
        );
    }

    /**
     * Drop receipt items that belong to a cancelled (voided) receipt.
     *
     * The sale never happened, so those lines must not show up in any item
     * total. Every other sales report already filters on receipt_status (see
     * SalesSummary / SalesByOutlet); without this the item level numbers
     * disagreed with the summary whenever a receipt was cancelled.
     *
     * whereDoesntHave (rather than whereHas('receipt', '!=' cancelled)) keeps
     * receipt items whose receipt_id is null — that column is nullable and
     * those orphaned rows were counted before, so this stays a pure removal
     * of cancelled sales.
     *
     * @param  Builder<ReceiptItem>  $query
     */
    public static function excludeCancelledReceipts($query): void
    {
        // Cast to string: receipt_status is varchar on PostgreSQL (Laravel's
        // enum() column type has no native equivalent there), so binding an int
        // raises "operator does not exist: character varying = integer".
        $query->whereDoesntHave(
            'receipt',
            fn ($q) => $q->where('receipt_status', (string) ReceiptStatusEnum::Cancelled()->value)
        );
    }

    private static function applyReceiptItemFilters($query, array $filters): void
    {
        self::excludeCancelledReceipts($query);

        $start = null;
        $end = null;
        if ($filters['yearFilter']) {
            $start = Carbon::createFromDate((int) $filters['yearFilter'], 1, 1);
            $end = Carbon::createFromDate((int) $filters['yearFilter'], 12, 31);
        }
        if ($filters['periodFilter']) {
            $start = Carbon::parse($filters['periodStart']);
            $end = Carbon::parse($filters['periodEnd']);
        }

        HourWindow::apply($query, 'created_at', $start, $end, $filters['fromHrFilter'], $filters['toHrFilter']);

        $query->when($filters['outletFilter'], fn ($q) => $q->whereHas('receipt', fn ($q) => $q->whereIn('outlet_id', $filters['outletFilter'])))
            ->when($filters['staffFilter'], fn ($q) => $q->whereHas('receipt', fn ($q) => $q->whereIn('staff_id', $filters['staffFilter'])))
            ->when($filters['orderOptionFilter'], fn ($q) => $q->whereHas('receipt', fn ($q) => $q->whereIn('order_option_id', $filters['orderOptionFilter'])))
            ->when($filters['posDeviceFilter'], fn ($q) => $q->whereHas('receipt', fn ($q) => $q->whereIn('pos_device_id', $filters['posDeviceFilter'])));
    }

    public static function generateQuery($filterData)
    {
        return self::reportQuery($filterData);
    }

    private static function reportNameExpression(Builder $query): string
    {
        $variantName = match ($query->getConnection()->getDriverName()) {
            'pgsql' => "(sales_lines.variants::json->>'name')",
            'sqlite' => "json_extract(sales_lines.variants, '$.name')",
            default => "JSON_UNQUOTE(JSON_EXTRACT(sales_lines.variants, '$.name'))",
        };

        $fullName = match ($query->getConnection()->getDriverName()) {
            'pgsql', 'sqlite' => "items.name || ' ' || $variantName",
            default => "CONCAT(items.name, ' ', $variantName)",
        };

        return "CASE WHEN NULLIF($variantName, '') IS NULL THEN items.name ELSE $fullName END";
    }

    public static function reportQuery(?array $filterData = null): Builder
    {
        $filters = self::parseFilters($filterData);
        $lines = ReceiptItem::query();
        self::applyReceiptItemFilters($lines, $filters);

        $query = Item::query()
            ->joinSub($lines, 'sales_lines', fn ($join) => $join->on('sales_lines.item_id', '=', 'items.id'));

        $name = self::reportNameExpression($query);

        return $query
            ->selectRaw("MIN(sales_lines.id) as id, $name as report_name")
            ->addSelect('items.sku', 'items.category_id', 'items.sold_by')
            ->selectRaw('SUM(CASE WHEN NOT sales_lines.is_refunded THEN sales_lines.quantity ELSE 0 END) as report_quantity')
            ->selectRaw('SUM(CASE WHEN sales_lines.is_refunded THEN sales_lines.quantity ELSE 0 END) as report_refunded_quantity')
            ->selectRaw('SUM(CASE WHEN NOT sales_lines.is_refunded THEN sales_lines.gross_amount ELSE 0 END) as report_gross_sales')
            ->selectRaw('SUM(CASE WHEN sales_lines.is_refunded THEN sales_lines.price ELSE 0 END) as report_refunds')
            ->selectRaw('SUM(CASE WHEN NOT sales_lines.is_refunded THEN sales_lines.total_discount ELSE 0 END) as report_discounts')
            ->selectRaw('SUM(CASE WHEN NOT sales_lines.is_refunded THEN sales_lines.net_sale ELSE 0 END) as report_net_sales')
            ->selectRaw('SUM(CASE WHEN NOT sales_lines.is_refunded THEN sales_lines.total_tax ELSE 0 END) as report_taxes')
            ->selectRaw('SUM(CASE WHEN NOT sales_lines.is_refunded THEN sales_lines.quantity * COALESCE(sales_lines.cost, items.cost, 0) ELSE 0 END) as report_cost')
            ->selectRaw('SUM(CASE WHEN NOT sales_lines.is_refunded THEN sales_lines.net_sale - sales_lines.quantity * COALESCE(sales_lines.cost, items.cost, 0) ELSE 0 END) as report_profit')
            ->groupBy('items.id', 'items.name', 'items.sku', 'items.category_id', 'items.sold_by')
            ->groupByRaw($name);
    }

    public function table(Table $table): Table
    {
        return $table
            ->poll('5s')
            ->query(self::reportQuery($this->filters))
            ->defaultSort('report_quantity', 'desc')
            ->defaultKeySort(false)
            ->columns([
                TextColumn::make('report_name')
                    ->label('Item')
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('report_name', $direction))
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $name = self::reportNameExpression($query);

                        return $query->whereRaw("LOWER($name) LIKE ?", ['%'.mb_strtolower($search).'%']);
                    }),
                TextColumn::make('report_quantity')
                    ->label('Items Sold')
                    ->numeric(decimalPlaces: 0, maxDecimalPlaces: 3)
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('report_quantity', $direction))
                    ->toggleable(),
                TextColumn::make('report_gross_sales')->label('Gross Sale')->numeric(decimalPlaces: 2)->toggleable(),
                TextColumn::make('report_refunds')->label('Refunds')->numeric(decimalPlaces: 2)->toggleable(),
                TextColumn::make('report_discounts')->label('Discounts')->numeric(decimalPlaces: 2)->toggleable(),
                TextColumn::make('report_net_sales')->label('Net Sales')->numeric(decimalPlaces: 2)->toggleable(),
                TextColumn::make('report_taxes')->label('Taxes')->numeric(decimalPlaces: 2)->toggleable(),
                TextColumn::make('report_cost')->label('Cost')->numeric(decimalPlaces: 2)->toggleable(),
                TextColumn::make('report_profit')->label('Gross Profit')->numeric(decimalPlaces: 2)->toggleable(),
            ]);
    }
}
