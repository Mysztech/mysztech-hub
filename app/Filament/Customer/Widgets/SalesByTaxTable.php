<?php

namespace App\Filament\Customer\Widgets;

use App\Enums\ReceiptStatusEnum;
use App\Models\Receipt;
use App\Models\Tax;
use Carbon\Carbon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\DB;

class SalesByTaxTable extends BaseWidget
{
    use InteractsWithPageFilters;

    protected int|string|array $columnSpan = 'full';

    public static function generateQuery($filterData)
    {
        // First, create a subquery to extract tax information from receipt_items
        // `taxes` stays a text column (not converted to jsonb — see migration
        // notes), so every access here casts inline. MySQL's JSON type can
        // never hold '' — PostgreSQL's ::jsonb cast throws on it — so the
        // empty-string rows found during the data migration must be excluded
        // before the cast runs, not just NULLs.
        $taxSubquery = DB::table('receipt_items')
            ->select([
                'receipt_id',
                DB::raw("(taxes::jsonb -> 0 ->> 'name') as tax_name"),
                DB::raw("(taxes::jsonb -> 0 ->> 'id') as tax_id"),
                DB::raw("((taxes::jsonb -> 0 ->> 'totalTaxAmount')::decimal(10,2)) as item_tax_amount"),
            ])
            ->whereNotNull('taxes')
            ->where('taxes', '!=', '')
            ->whereRaw('jsonb_array_length(taxes::jsonb) > 0');

        // Cast to string: receipt_status is varchar on Postgres (enum()
        // migrates to varchar + check constraint there), which has no
        // `= integer` operator.
        $normalStatus = (string) ReceiptStatusEnum::Normal()->value;
        $refundedStatus = (string) ReceiptStatusEnum::Refunded()->value;

        // Main query using the subquery
        return Receipt::query()
            ->joinSub($taxSubquery, 'tax_data', function ($join) {
                $join->on('receipts.id', '=', 'tax_data.receipt_id');
            })
            ->select(['tax_data.tax_name as name', 'tax_data.tax_id as id'])
            // Each binding travels with its own selectRaw call rather than a
            // trailing chain of addBinding()s that has to stay in positional
            // lockstep with six separate raw fragments above it — the same
            // values, just no longer fragile to reordering.
            ->selectRaw('COUNT(DISTINCT CASE WHEN receipts.receipt_status = ? THEN receipts.id END) as payment_transactions', [$normalStatus])
            ->selectRaw('COALESCE(SUM(DISTINCT CASE WHEN receipts.receipt_status = ? THEN receipts.payable_amount END), 0) as payment_amount', [$normalStatus])
            ->selectRaw('COUNT(DISTINCT CASE WHEN receipts.receipt_status = ? THEN receipts.id END) as refund_transactions', [$refundedStatus])
            ->selectRaw('COALESCE(SUM(DISTINCT CASE WHEN receipts.receipt_status = ? THEN receipts.payable_amount END), 0) as refund_amount', [$refundedStatus])
            ->selectRaw('COALESCE(SUM(DISTINCT CASE WHEN receipts.receipt_status = ? THEN receipts.net_sale END), 0) as net_amount', [$normalStatus])
            ->selectRaw('COALESCE(SUM(CASE WHEN receipts.receipt_status = ? THEN tax_data.item_tax_amount ELSE 0 END), 0) as total_tax_amount', [$normalStatus])
            ->when(isset($filterData['filterYear']) && ! empty($filterData['filterYear']), function ($query) use ($filterData) {
                $year = (int) $filterData['filterYear'];
                $startDate = Carbon::createFromDate($year, 1, 1)->startOfDay();
                $endDate = Carbon::createFromDate($year, 12, 31)->endOfDay();
                $query->whereBetween('receipts.created_at', [$startDate, $endDate]);
            })
            ->when(isset($filterData['filterPeriod']) && ! empty($filterData['filterPeriod']), function ($query) use ($filterData) {
                [$start, $end] = explode(' - ', $filterData['filterPeriod']);
                $startDate = Carbon::createFromFormat('d/m/Y', trim($start))->startOfDay();
                $endDate = Carbon::createFromFormat('d/m/Y', trim($end))->endOfDay();
                $query->whereBetween('receipts.created_at', [$startDate, $endDate]);
            })
            ->when(empty($filterData['filterYear']) && empty($filterData['filterPeriod']), function ($query) {
                // Default to today if no date filter is set
                $query->whereBetween('receipts.created_at', [now()->startOfDay(), now()->endOfDay()]);
            })
            ->when(! empty($filterData['filterFromHour']), function ($query) use ($filterData) {
                $fromTime = Carbon::parse($filterData['filterFromHour'])->format('H:i:s');
                $query->whereRaw('receipts.created_at::time >= ?', [$fromTime]);
            })
            ->when(! empty($filterData['filterToHour']), function ($query) use ($filterData) {
                $toTime = Carbon::parse($filterData['filterToHour'])->format('H:i:s');
                $query->whereRaw('receipts.created_at::time <= ?', [$toTime]);
            })
            ->when(isset($filterData['filterStaff']) && ! empty($filterData['filterStaff']), function ($query) use ($filterData) {
                $staffIds = array_values($filterData['filterStaff']);
                $query->whereIn('receipts.staff_id', $staffIds);
            })
            ->when(isset($filterData['filterOutlet']) && ! empty($filterData['filterOutlet']), function ($query) use ($filterData) {
                $outletIds = is_array($filterData['filterOutlet']) ? array_values($filterData['filterOutlet']) : [$filterData['filterOutlet']];
                $query->whereIn('receipts.outlet_id', $outletIds);
            })
            ->when(isset($filterData['filterOrderOption']) && ! empty($filterData['filterOrderOption']), function ($query) use ($filterData) {
                $ids = is_array($filterData['filterOrderOption']) ? array_values($filterData['filterOrderOption']) : [$filterData['filterOrderOption']];
                $query->whereIn('receipts.order_option_id', $ids);
            })
            ->when(isset($filterData['filterPosDevice']) && ! empty($filterData['filterPosDevice']), function ($query) use ($filterData) {
                $ids = is_array($filterData['filterPosDevice']) ? array_values($filterData['filterPosDevice']) : [$filterData['filterPosDevice']];
                $query->whereIn('receipts.pos_device_id', $ids);
            })
            ->when(isset($filterData['filterCustomer']) && ! empty($filterData['filterCustomer']), function ($query) use ($filterData) {
                $ids = is_array($filterData['filterCustomer']) ? array_values($filterData['filterCustomer']) : [$filterData['filterCustomer']];
                $query->whereIn('receipts.customer_id', $ids);
            })
            ->groupBy('tax_data.tax_name', 'tax_data.tax_id')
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
            ->heading('')
            ->query($this->queryData())
            ->poll('10s')
            ->emptyStateHeading('No taxable sales yet.')
            ->defaultKeySort(false)
            ->columns([
                TextColumn::make('name')
                    ->label('Tax'),

                TextColumn::make('payment_transactions')
                    ->label('Taxable products sold quantity')
                    ->numeric(0),

                TextColumn::make('payment_amount')
                    ->label('Taxable sales')
                    ->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    )
                    ->default(0),

                TextColumn::make('net_amount')
                    ->label('Net sales')
                    ->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    )
                    ->default(0),

                TextColumn::make('total_tax_amount')
                    ->label('Tax amount')
                    ->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    )
                    ->default(0),
            ]);
    }
}
