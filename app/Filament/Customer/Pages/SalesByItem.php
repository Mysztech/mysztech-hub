<?php

namespace App\Filament\Customer\Pages;

use App\Enums\ItemSoldByEnum;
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
        $query = Item::query();
        $filters = self::parseFilters($filterData);

        $query = $query
            ->whereHas('receiptItems', function ($q) use ($filters) {
                self::applyReceiptItemFilters($q, $filters);
            })
            ->with(['receiptItems' => function ($q) use ($filters) {
                self::applyReceiptItemFilters($q, $filters);
            }]);

        return $query;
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
            ->defaultSort('item_sold', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Item')
                    ->searchable(),

                TextColumn::make('item_sold')
                    ->sortable(query: function ($query, $direction) {
                        $filters = self::parseFilters($this->filters);

                        return $query->withSum(['receiptItems as item_sold_sum' => function ($q) use ($filters) {
                            $q->where('is_refunded', false);
                            self::applyReceiptItemFilters($q, $filters);
                        }], 'quantity')
                            ->orderBy('item_sold_sum', $direction);
                    })
                    ->state(function (Item $record) {
                        $state = $record->receiptItems
                            ->where('is_refunded', false)
                            ->sum('quantity');

                        // If no quantity, return 0
                        if ($state == 0) {
                            return 0;
                        }

                        // Import the enum
                        $itemEnum = ItemSoldByEnum::class;

                        // Format based on sold_by type using the enum
                        if ($record->sold_by == $itemEnum::Item()->value) {
                            return (int) $state;
                        } elseif ($record->sold_by == $itemEnum::Measurement()->value) {
                            return number_format((float) $state, 3);
                        }

                        // Default to float if sold_by is not set or is something else
                        return number_format((float) $state, 3);
                    })
                    ->toggleable()
                    ->label('Items Sold')
                    ->default(0),

                TextColumn::make('gross_sales')
                    ->toggleable()
                    ->label('Gross Sale')
                    ->state(function (Item $record) {
                        return $record->receiptItems
                            ->where('is_refunded', false)
                            ->sum('gross_amount');
                    })
                    ->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    )
                    ->default(0),

                TextColumn::make('refunds')
                    ->toggleable()
                    ->state(function (Item $record) {
                        return $record->receiptItems
                            ->where('is_refunded', true)
                            ->sum('price');
                    })
                    ->label('Refunds')
                    ->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    )
                    ->default(0),

                TextColumn::make('discounts')
                    ->toggleable()
                    ->state(function (Item $record) {
                        return $record->receiptItems
                            ->where('is_refunded', false)
                            ->sum('total_discount');
                    })
                    ->label('Discounts')
                    ->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    )
                    ->default(0),

                TextColumn::make('net_sales')
                    ->toggleable()
                    ->state(function (Item $record) {
                        return $record->receiptItems
                            ->where('is_refunded', false)
                            ->sum('net_sale');
                    })
                    ->label('Net Sales')
                    ->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    )
                    ->default(0),

                TextColumn::make('taxes')
                    ->toggleable()
                    ->state(function (Item $record) {
                        return $record->receiptItems
                            ->where('is_refunded', false)
                            ->sum('total_tax');
                    })
                    ->label('Taxes')
                    ->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    )
                    ->default(0),

                TextColumn::make('total_cost')
                    ->toggleable()
                    ->state(function (Item $record) {
                        return $record->receiptItems
                            ->where('is_refunded', false)
                            ->sum(fn ($receiptItem) => $receiptItem->quantity * $record->cost);
                    })
                    ->label('Cost')
                    ->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    )
                    ->default(0),

                TextColumn::make('gross_profit')
                    ->toggleable()
                    ->label('Gross Profit')
                    ->state(function (Item $record) {
                        $netSales = $record->receiptItems
                            ->where('is_refunded', false)
                            ->sum('net_sale');

                        $totalCost = $record->receiptItems
                            ->where('is_refunded', false)
                            ->sum(fn ($receiptItem) => $receiptItem->quantity * $record->cost);

                        return $netSales - $totalCost;
                    })
                    ->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    )
                    ->default(0),

            ])
            ->recordActions([
                // ...
            ])
            ->toolbarActions([
                // ...
            ]);
    }
}
