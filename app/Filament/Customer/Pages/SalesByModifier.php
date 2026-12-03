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
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

class SalesByModifier extends Page implements HasForms, HasTable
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
            ->whereRaw('NOT receipt_items.is_refunded')
            ->whereNotNull('receipt_items.modifiers');

        $companyId ? $query->where('outlets.company_id', $companyId) : $query->whereRaw('1 = 0');
        HourWindow::apply($query, 'receipt_items.created_at', $start, $end, $filters['filterFromHour'] ?? null, $filters['filterToHour'] ?? null);

        foreach (['filterOutlet' => 'outlet_id', 'filterStaff' => 'staff_id', 'filterOrderOption' => 'order_option_id', 'filterPosDevice' => 'pos_device_id', 'filterCustomer' => 'customer_id'] as $filter => $column) {
            if (! empty($filters[$filter])) {
                $query->whereIn("receipts.$column", (array) $filters[$filter]);
            }
        }

        $driver = $query->getConnection()->getDriverName();
        if ($driver === 'pgsql') {
            $query->crossJoin(DB::raw("LATERAL jsonb_array_elements(CASE WHEN jsonb_typeof(receipt_items.modifiers::jsonb) = 'array' THEN receipt_items.modifiers::jsonb ELSE '[]'::jsonb END) AS modifier(value)"))
                ->crossJoin(DB::raw("LATERAL jsonb_array_elements(CASE WHEN jsonb_typeof(modifier.value->'modifier_options') = 'array' THEN modifier.value->'modifier_options' ELSE '[]'::jsonb END) AS modifier_option(value)"));
            $group = "modifier.value->>'name'";
            $option = "modifier_option.value->>'name'";
            $price = "NULLIF(modifier_option.value->>'price', '')::numeric";
        } elseif ($driver === 'sqlite') {
            $query->crossJoin(DB::raw('json_each(receipt_items.modifiers) AS modifier'))
                ->crossJoin(DB::raw("json_each(modifier.value, '$.modifier_options') AS modifier_option"));
            $group = "json_extract(modifier.value, '$.name')";
            $option = "json_extract(modifier_option.value, '$.name')";
            $price = "CAST(json_extract(modifier_option.value, '$.price') AS NUMERIC)";
        } else {
            $query->crossJoin(DB::raw("JSON_TABLE(receipt_items.modifiers, '$[*]' COLUMNS (group_name VARCHAR(255) PATH '$.name', NESTED PATH '$.modifier_options[*]' COLUMNS (option_name VARCHAR(255) PATH '$.name', option_price DECIMAL(20, 4) PATH '$.price'))) AS modifier_option"));
            $group = 'modifier_option.group_name';
            $option = 'modifier_option.option_name';
            $price = 'modifier_option.option_price';
        }

        $key = in_array($driver, ['pgsql', 'sqlite'], true)
            ? "MIN(receipt_items.id) || ':' || LENGTH($group) || ':' || ($group) || ($option)"
            : "CONCAT(MIN(receipt_items.id), ':', LENGTH($group), ':', $group, $option)";

        return $query
            ->whereRaw("$group IS NOT NULL AND $option IS NOT NULL")
            ->selectRaw("$key as id, $group as modifier_name, $option as option_name")
            ->selectRaw('SUM(receipt_items.quantity) as quantity')
            ->selectRaw("CASE WHEN COUNT($price) = COUNT(*) THEN SUM(receipt_items.quantity * $price) ELSE NULL END as gross_sales")
            ->groupByRaw("$group, $option");
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(self::generateQuery($this->filters ?? [], auth()->user()?->staff?->company_id))
            ->defaultSort('gross_sales', 'desc')
            ->defaultKeySort(false)
            ->columns([
                TextColumn::make('modifier_name')->label('Modifier'),
                TextColumn::make('option_name')->label('Option'),
                TextColumn::make('quantity')->label('Quantity Sold')->numeric(decimalPlaces: 0, maxDecimalPlaces: 3),
                TextColumn::make('gross_sales')->label('Gross Modifier Sales')->numeric(decimalPlaces: 2)->placeholder('-'),
            ]);
    }
}
