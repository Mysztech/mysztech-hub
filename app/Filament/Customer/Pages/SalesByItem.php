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
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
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
            ->addSelect('items.id as report_item_id', 'items.name as report_item_name')
            ->addSelect('items.sku', 'items.category_id', 'items.sold_by')
            ->selectRaw("MAX(CASE WHEN NOT sales_lines.is_refunded AND sales_lines.modifiers LIKE '%__combo_receipt_snapshot__%' THEN 1 ELSE 0 END) as has_combo_snapshot")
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

    public static function reportRecords(?array $filterData = null): Collection
    {
        $records = self::reportQuery($filterData)->with('category')->get();
        $parents = $records->where('has_combo_snapshot', 1)->groupBy('report_item_id');
        if ($parents->isEmpty()) {
            return $records;
        }

        $variants = [];
        foreach (Item::query()->whereNotNull('variant_option_json')->get(['name', 'variant_option_json']) as $item) {
            $variants[$item->name][] = collect($item->variant_option_json)->pluck('name')->filter()->all();
        }

        $lines = ReceiptItem::query()
            ->where('is_refunded', false)
            ->where('modifiers', 'like', '%__combo_receipt_snapshot__%');
        self::applyReceiptItemFilters($lines, self::parseFilters($filterData));

        $children = [];
        foreach (array_chunk($parents->keys()->all(), 500) as $ids) {
            foreach ((clone $lines)->whereIn('item_id', $ids)->cursor() as $line) {
                $variant = data_get($line->variants, 'name');
                $parent = $parents[$line->item_id]->first(function (Item $record) use ($variant) {
                    $name = $variant === null || $variant === '' ? $record->report_item_name : $record->report_item_name.' '.$variant;

                    return $name === $record->report_name;
                });
                if (! $parent) {
                    continue;
                }
                foreach (is_array($line->modifiers) ? $line->modifiers : [] as $modifier) {
                    if (! is_array($modifier) || ($modifier['id'] ?? null) !== '__combo_receipt_snapshot__') {
                        continue;
                    }
                    foreach (self::receiptChoices($modifier, $variants) as $choice) {
                        $key = $parent->id.'|'.$choice['name'];
                        if (! isset($children[$key])) {
                            $children[$key] = new Item;
                            $children[$key]->forceFill([
                                'id' => 'combo-'.hash('sha256', $key),
                                'report_name' => $parent->report_name.' - '.$choice['name'],
                                'report_quantity' => 0,
                                'report_refunded_quantity' => 0,
                                'report_gross_sales' => 0,
                                'report_refunds' => 0,
                                'report_discounts' => 0,
                                'report_net_sales' => 0,
                                'report_taxes' => 0,
                                'report_cost' => 0,
                                'report_profit' => 0,
                            ]);
                        }
                        $children[$key]->report_quantity += $choice['quantity'] * (float) $line->quantity;
                    }
                }
            }
        }

        return $records->concat($children)->values();
    }

    private static function receiptChoices(array $snapshot, array $variants): array
    {
        if (is_array($snapshot['combo_receipt_items'] ?? null)) {
            $choices = [];
            foreach ($snapshot['combo_receipt_items'] as $item) {
                if (! is_array($item) || ! is_string($item['item_name'] ?? null) || $item['item_name'] === '' || ! is_numeric($item['quantity'] ?? null) || $item['quantity'] <= 0) {
                    continue;
                }
                $name = $item['variant_name'] ?? null;
                $choices[] = ['name' => $item['item_name'].(is_string($name) && $name !== '' ? ' '.$name : ''), 'quantity' => (float) $item['quantity']];
            }

            return $choices;
        }

        $choices = [];
        $lines = $snapshot['combo_receipt_lines'] ?? [];
        if (! is_array($lines)) {
            return [];
        }
        foreach ($lines as $index => $line) {
            if (! is_string($line) || ! preg_match('/^  (\d+) x (.+)$/u', $line, $matches)) {
                continue;
            }
            $name = $matches[2];
            $next = $lines[$index + 1] ?? null;
            // shortcut: old snapshots lack variant IDs; resolve only an unambiguous current catalog match.
            if (count($variants[$name] ?? []) === 1 && is_string($next) && preg_match('/^    (.+)$/u', $next, $option) && in_array($option[1], $variants[$name][0], true)) {
                $name .= ' '.$option[1];
            }
            $choices[] = ['name' => $name, 'quantity' => (int) $matches[1]];
        }

        return $choices;
    }

    public function table(Table $table): Table
    {
        return $table
            ->poll('5s')
            ->records(function (int|string $page, int|string $recordsPerPage, ?string $search, ?string $sortColumn, ?string $sortDirection) {
                $records = self::reportRecords($this->filters);
                if (filled($search)) {
                    $records = $records->filter(fn (Item $record) => str_contains(mb_strtolower($record->report_name), mb_strtolower($search)));
                }
                $records = $records->sortBy($sortColumn === 'report_name' ? 'report_name' : 'report_quantity', SORT_REGULAR, $sortDirection !== 'asc')->values();
                if ($recordsPerPage === 'all') {
                    return $records;
                }

                return new LengthAwarePaginator($records->forPage((int) $page, (int) $recordsPerPage), $records->count(), (int) $recordsPerPage, (int) $page, ['path' => request()->url(), 'pageName' => $this->getTablePaginationPageName()]);
            })
            ->defaultSort('report_quantity', 'desc')
            ->defaultKeySort(false)
            ->columns([
                TextColumn::make('report_name')
                    ->label('Item')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('report_quantity')
                    ->label('Items Sold')
                    ->numeric(decimalPlaces: 0, maxDecimalPlaces: 3)
                    ->sortable()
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
