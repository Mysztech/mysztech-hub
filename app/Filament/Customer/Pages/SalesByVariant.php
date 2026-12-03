<?php

namespace App\Filament\Customer\Pages;

use App\Enums\PermissionEnum;
use App\Enums\ReceiptStatusEnum;
use App\Models\Receipt;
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

class SalesByVariant extends Page implements HasForms, HasTable
{
    use HasDashboardFilter;
    use InteractsWithForms;
    use InteractsWithTable;

    protected string $view = 'filament.customer.pages.sales-by-item';

    protected static string|\UnitEnum|null $navigationGroup = 'Dashboard';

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
        return (bool) auth()->user()?->can(PermissionEnum::ViewSalesReport()->value);
    }

    protected function getHeaderActions(): array
    {
        return $this->dashboardFilters(Receipt::class);
    }

    public static function generateQuery(array $filters, ?string $companyId): Builder
    {
        $start = now()->startOfDay();
        $end = now()->endOfDay();

        if (! empty($filters['filterYear'])) {
            $start = Carbon::createFromDate((int) $filters['filterYear'], 1, 1)->startOfDay();
            $end = Carbon::createFromDate((int) $filters['filterYear'], 12, 31)->endOfDay();
        }
        if (! empty($filters['filterPeriod'])) {
            [$from, $to] = explode(' - ', $filters['filterPeriod']);
            $start = Carbon::createFromFormat('d/m/Y', trim($from))->startOfDay();
            $end = Carbon::createFromFormat('d/m/Y', trim($to))->endOfDay();
        }

        $query = ReceiptItem::query()
            ->join('receipts', 'receipts.id', '=', 'receipt_items.receipt_id')
            ->join('outlets', 'outlets.id', '=', 'receipts.outlet_id')
            ->where('receipts.receipt_status', '!=', (string) ReceiptStatusEnum::Cancelled()->value)
            ->whereNotNull('receipt_items.variants');

        $companyId ? $query->where('outlets.company_id', $companyId) : $query->whereRaw('1 = 0');

        HourWindow::apply($query, 'receipt_items.created_at', $start, $end, $filters['filterFromHour'] ?? null, $filters['filterToHour'] ?? null);

        foreach (['filterOutlet' => 'outlet_id', 'filterStaff' => 'staff_id', 'filterOrderOption' => 'order_option_id', 'filterPosDevice' => 'pos_device_id', 'filterCustomer' => 'customer_id'] as $filter => $column) {
            if (! empty($filters[$filter])) {
                $query->whereIn("receipts.$column", (array) $filters[$filter]);
            }
        }

        $variantName = match ($query->getConnection()->getDriverName()) {
            'pgsql' => "receipt_items.variants::json->>'name'",
            'sqlite' => "json_extract(receipt_items.variants, '$.name')",
            default => "JSON_UNQUOTE(JSON_EXTRACT(receipt_items.variants, '$.name'))",
        };

        return $query
            ->whereRaw("$variantName IS NOT NULL")
            ->selectRaw("MIN(receipt_items.id) as id, receipt_items.item_id, receipt_items.name as item_name, $variantName as variant_name")
            ->selectRaw('SUM(CASE WHEN NOT receipt_items.is_refunded THEN receipt_items.quantity ELSE 0 END) as quantity')
            ->selectRaw('SUM(CASE WHEN NOT receipt_items.is_refunded THEN receipt_items.gross_amount ELSE 0 END) as gross_sales')
            ->selectRaw('SUM(CASE WHEN NOT receipt_items.is_refunded THEN receipt_items.total_discount ELSE 0 END) as discounts')
            ->selectRaw('SUM(CASE WHEN NOT receipt_items.is_refunded THEN receipt_items.net_sale ELSE 0 END) as net_sales')
            ->selectRaw('SUM(CASE WHEN NOT receipt_items.is_refunded THEN receipt_items.total_tax ELSE 0 END) as taxes')
            ->selectRaw('SUM(CASE WHEN receipt_items.is_refunded THEN receipt_items.price ELSE 0 END) as refunds')
            ->groupBy('receipt_items.item_id', 'receipt_items.name')
            ->groupByRaw($variantName);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(self::generateQuery($this->filters ?? [], auth()->user()?->staff?->company_id))
            ->defaultSort('gross_sales', 'desc')
            ->defaultKeySort(false)
            ->columns([
                TextColumn::make('item_name')->label('Item'),
                TextColumn::make('variant_name')->label('Variant'),
                TextColumn::make('quantity')->label('Items Sold')->numeric(decimalPlaces: 0, maxDecimalPlaces: 3),
                TextColumn::make('gross_sales')->label('Gross Sales')->numeric(decimalPlaces: 2),
                TextColumn::make('refunds')->label('Refunds')->numeric(decimalPlaces: 2),
                TextColumn::make('discounts')->label('Discounts')->numeric(decimalPlaces: 2),
                TextColumn::make('net_sales')->label('Net Sales')->numeric(decimalPlaces: 2),
                TextColumn::make('taxes')->label('Taxes')->numeric(decimalPlaces: 2),
            ]);
    }
}
