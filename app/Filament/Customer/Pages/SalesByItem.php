<?php

namespace App\Filament\Customer\Pages;

use App\Enums\ItemSoldByEnum;
use App\Enums\PermissionEnum;
use App\Filament\Exports\SalesByItemExporter;
use App\Models\Item;
use App\Models\Outlet;
use App\Traits\HasDashboardFilter;
use Carbon\Carbon;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Group;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Filament\Actions\ExportAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Malzariey\FilamentDaterangepickerFilter\Filters\DateRangeFilter;
use Livewire\Attributes\Url;

class SalesByItem extends Page implements HasTable
{
    use HasDashboardFilter;
    use InteractsWithTable;
    //protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected string $view = 'filament.customer.pages.sales-by-item';

    protected static string | \UnitEnum | null $navigationGroup = 'Dashboard';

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
            ExportAction::make()
                ->exporter(SalesByItemExporter::class)
                ->icon('heroicon-o-document-arrow-down')
                ->color('primary')
                ->label('Export')
                ->maxRows(100000),
        ];
    }

    public static function generateQuery($filterData)
    {

        $query = Item::query();

        $yearFilter = isset($filterData['filterYear']) ? $filterData['filterYear'] : null;
        $periodFilter =  isset($filterData['filterPeriod']) ? $filterData['filterPeriod'] : null;
        $fromHrFilter = isset($filterData['filterFromHour']) ? $filterData['filterFromHour'] : null;
        $toHrFilter = isset($filterData['filterToHour']) ? $filterData['filterToHour'] : null;
        $outletFilter = isset($filterData['filterOutlet']) && !empty($filterData['filterOutlet']) ? $filterData['filterOutlet'] : null;
        $staffFilter = isset($filterData['filterStaff']) && !empty($filterData['filterStaff']) ? $filterData['filterStaff'] : null;
        $orderOptionFilter = isset($filterData['filterOrderOption']) && !empty($filterData['filterOrderOption']) ? $filterData['filterOrderOption'] : null;
        $posDeviceFilter = isset($filterData['filterPosDevice']) && !empty($filterData['filterPosDevice']) ? $filterData['filterPosDevice'] : null;

        if (!isset($filterData['filterYear']) && !isset($filterData['filterPeriod'])) {
            $yearFilter = Carbon::now()->year;
        }

        $periodStart = null;
        $periodEnd = null;
        if ($periodFilter != null) {
            $period = explode(' - ', $filterData['filterPeriod']);
            $periodStart = str_replace('/', '-', $period[0]);
            $periodEnd = str_replace('/', '-', $period[1]);
        }

        $query = $query
            ->whereHas('receiptItems', function ($q) use ($yearFilter, $periodFilter, $fromHrFilter, $toHrFilter, $outletFilter, $staffFilter, $periodStart, $periodEnd, $orderOptionFilter, $posDeviceFilter) {
                $q->when($yearFilter, fn($q) => $q->whereYear('created_at', $yearFilter))
                    ->when($periodFilter, fn($q) => $q->whereBetween('created_at', [Carbon::parse($periodStart)->startOfDay(), Carbon::parse($periodEnd)->endOfDay()]))
                    ->when($fromHrFilter, fn($q) => $q->whereTime('created_at', '>=', $fromHrFilter))
                    ->when($toHrFilter, fn($q) => $q->whereTime('created_at', '<=', $toHrFilter))
                    ->when($outletFilter, fn($q) => $q->whereHas('receipt', fn($q) => $q->whereIn('outlet_id', $outletFilter)))
                    ->when($staffFilter, fn($q) => $q->whereHas('receipt', fn($q) => $q->whereIn('staff_id', $staffFilter)))
                    ->when($orderOptionFilter, fn($q) => $q->whereHas('receipt', fn($q) => $q->whereIn('order_option_id', $orderOptionFilter)))
                    ->when($posDeviceFilter, fn($q) => $q->whereHas('receipt', fn($q) => $q->whereIn('pos_device_id', $posDeviceFilter)));
            })
            ->with(['receiptItems' => function ($q) use ($yearFilter, $periodFilter, $fromHrFilter, $toHrFilter, $outletFilter, $staffFilter, $periodStart, $periodEnd, $orderOptionFilter, $posDeviceFilter) {
                $q->when($yearFilter, fn($q) => $q->whereYear('created_at', $yearFilter))
                    ->when($periodFilter, fn($q) => $q->whereBetween('created_at', [Carbon::parse($periodStart)->startOfDay(), Carbon::parse($periodEnd)->endOfDay()]))
                    ->when($fromHrFilter, fn($q) => $q->whereTime('created_at', '>=', $fromHrFilter))
                    ->when($toHrFilter, fn($q) => $q->whereTime('created_at', '<=', $toHrFilter))
                    ->when($outletFilter, fn($q) => $q->whereHas('receipt', fn($q) => $q->whereIn('outlet_id', $outletFilter)))
                    ->when($staffFilter, fn($q) => $q->whereHas('receipt', fn($q) => $q->whereIn('staff_id', $staffFilter)))
                    ->when($orderOptionFilter, fn($q) => $q->whereHas('receipt', fn($q) => $q->whereIn('order_option_id', $orderOptionFilter)))
                    ->when($posDeviceFilter, fn($q) => $q->whereHas('receipt', fn($q) => $q->whereIn('pos_device_id', $posDeviceFilter)));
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
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Item')
                    ->searchable(),

                TextColumn::make('item_sold')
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
                        } else if ($record->sold_by == $itemEnum::Measurement()->value) {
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
                            ->sum(fn($receiptItem) => $receiptItem->quantity * $record->cost);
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
                            ->sum(fn($receiptItem) => $receiptItem->quantity * $record->cost);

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
