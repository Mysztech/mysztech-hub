<?php

namespace App\Filament\Customer\Widgets;

use App\Enums\ReceiptStatusEnum;
use App\Helper;
use App\Models\PaymentType;
use App\Models\Receipt;
use App\Services\ExportQueryService;
use Carbon\Carbon;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\Log;

class SalesByPaymentTypeTable extends BaseWidget
{
    use InteractsWithPageFilters;

    protected int|string|array $columnSpan = 'full';

    public static function generateQuery($filterData)
    {
        // Start with a base query
        $query = PaymentType::query()->select('name', DB::raw('MIN(id) as id'))
            ->groupBy('name')
            ->orderBy('name');

        // Default date range to today if not set
        $startDate = now()->startOfDay();
        $endDate = now()->endOfDay();

        // If filterYear is set, ensure the date range covers the entire year
        if (isset($filterData['filterYear']) && !empty($filterData['filterYear'])) {
            $year = (int)$filterData['filterYear'];
            $startDate = Carbon::createFromDate($year, 1, 1)->startOfDay();
            $endDate = Carbon::createFromDate($year, 12, 31)->endOfDay();
        }

        // Apply date range filter if set
        if (isset($filterData['filterPeriod']) && !empty($filterData['filterPeriod'])) {
            // Handle string format: "01/01/2025 - 31/12/2025"
            list($start, $end) = explode(' - ', $filterData['filterPeriod']);
            $startDate = Carbon::createFromFormat('d/m/Y', trim($start))->startOfDay();
            $endDate = Carbon::createFromFormat('d/m/Y', trim($end))->endOfDay();
        }

        // Build a base receipt query with common filters
        $baseReceiptQuery = function ($query) use ($filterData, $startDate, $endDate) {
            $query->whereBetween('created_at', [$startDate, $endDate]);

            // Apply time filters if set
            if (!empty($filterData['filterFromHour'])) {
                $fromTime = Carbon::parse($filterData['filterFromHour'])->format('H:i:s');
                $query->whereRaw("TIME(created_at) >= ?", [$fromTime]);
            }

            if (!empty($filterData['filterToHour'])) {
                $toTime = Carbon::parse($filterData['filterToHour'])->format('H:i:s');
                $query->whereRaw("TIME(created_at) <= ?", [$toTime]);
            }

            // Apply staff filter if set
            if (isset($filterData['filterStaff']) && !empty($filterData['filterStaff'])) {
                $staffIds = array_values($filterData['filterStaff']);
                $query->whereIn('staff_id', $staffIds);
            }

            // Apply outlet filter if set
            if (isset($filterData['filterOutlet']) && !empty($filterData['filterOutlet'])) {
                $outletIds = is_array($filterData['filterOutlet']) ? array_values($filterData['filterOutlet']) : [$filterData['filterOutlet']];
                $query->whereIn('outlet_id', $outletIds);
            } else {
                // Ensure payment types are associated with at least one outlet
                $query->whereHas('outlet');
            }

            // Apply order option filter if set
            if (isset($filterData['filterOrderOption']) && !empty($filterData['filterOrderOption'])) {
                $ids = is_array($filterData['filterOrderOption']) ? array_values($filterData['filterOrderOption']) : [$filterData['filterOrderOption']];
                $query->whereIn('order_option_id', $ids);
            }

            // Apply pos device filter if set
            if (isset($filterData['filterPosDevice']) && !empty($filterData['filterPosDevice'])) {
                $ids = is_array($filterData['filterPosDevice']) ? array_values($filterData['filterPosDevice']) : [$filterData['filterPosDevice']];
                $query->whereIn('pos_device_id', $ids);
            }

            if (isset($filterData['filterCustomer']) && count($filterData['filterCustomer']) > 0) {
                $ids = is_array($filterData['filterCustomer']) ? array_values($filterData['filterCustomer']) : [$filterData['filterCustomer']];
                $query->whereIn('customer_id', $ids);
            }

            return $query;
        };

        // Add payment transactions count (receipt_status = Normal)
        $query->withCount([
            'receipts as payment_transactions' => function (Builder $query) use ($baseReceiptQuery) {
                $baseReceiptQuery($query)->where('receipt_status', ReceiptStatusEnum::Normal()->value);
            }
        ]);

        // Add refund transactions count (receipt_status = Refunded)
        $query->withCount([
            'receipts as refund_transactions' => function (Builder $query) use ($baseReceiptQuery) {
                $baseReceiptQuery($query)->where('receipt_status', ReceiptStatusEnum::Refunded()->value);
            }
        ]);

        // Add payment amount sum directly using DB::raw
        $query->withSum([
            'receipts as payment_amount' => function (Builder $query) use ($baseReceiptQuery) {
                $baseReceiptQuery($query)->where('receipt_status', ReceiptStatusEnum::Normal()->value);
            }
        ], 'payable_amount');

        // Add refund amount sum directly using DB::raw
        // Add payment amount sum directly using DB::raw
        $query->withSum([
            'receipts as refund_amount' => function (Builder $query) use ($baseReceiptQuery) {
                $baseReceiptQuery($query)->where('receipt_status', ReceiptStatusEnum::Refunded()->value);
            }
        ], 'payable_amount');

        // Calculate net amount directly using the same approach
        // Add payment amount sum directly using DB::raw
        $query->withSum([
            'receipts as net_amount' => function (Builder $query) use ($baseReceiptQuery) {
                $baseReceiptQuery($query)->where('receipt_status', ReceiptStatusEnum::Normal()->value);
            }
        ], 'net_sale');

        // Apply outlet filter to payment type
        if (isset($filterData['filterOutlet']) && !empty($filterData['filterOutlet'])) {
            $outletIds = is_array($filterData['filterOutlet']) ? array_values($filterData['filterOutlet']) : [$filterData['filterOutlet']];
            $query->whereHas('outlets', fn($q) => $q->whereIn('id', $outletIds));
        }

        return $query;
    }

    private function queryData()
    {
        // Use filters from page
        $filterData = $this->pageFilters ?? [];
        return self::generateQuery($filterData);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('')
            ->query($this->queryData())
            ->poll('10s')
            ->emptyStateHeading('No transactions yet.')
            ->columns([
                TextColumn::make('name')
                    ->label('Payment type')
                    ->searchable(),

                TextColumn::make('payment_transactions')
                    ->label('Payment transactions')
                    ->numeric(0),

                TextColumn::make('payment_amount')
                    ->label('Payment amount')
                    ->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    )
                    ->default(0),

                TextColumn::make('refund_transactions')
                    ->label('Refund transactions')
                    ->numeric(0),

                TextColumn::make('refund_amount')
                    ->label('Refund amount')
                    ->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    )
                    ->default(0),

                TextColumn::make('net_amount')
                    ->label('Net amount')
                    ->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    )
                    ->default(0),
            ]);
    }
}
