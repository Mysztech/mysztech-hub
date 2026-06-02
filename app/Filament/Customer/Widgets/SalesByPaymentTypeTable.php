<?php

namespace App\Filament\Customer\Widgets;

use App\Enums\ReceiptStatusEnum;
use App\Models\PaymentType;
use App\Models\Receipt;
use Carbon\Carbon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class SalesByPaymentTypeTable extends BaseWidget
{
    use InteractsWithPageFilters;

    protected int|string|array $columnSpan = 'full';

    public static function generateQuery($filterData)
    {
        // Default date range to today if not set
        $startDate = now()->startOfDay();
        $endDate = now()->endOfDay();

        // If filterYear is set, ensure the date range covers the entire year
        if (isset($filterData['filterYear']) && ! empty($filterData['filterYear'])) {
            $year = (int) $filterData['filterYear'];
            $startDate = Carbon::createFromDate($year, 1, 1)->startOfDay();
            $endDate = Carbon::createFromDate($year, 12, 31)->endOfDay();
        }

        // Apply date range filter if set
        if (isset($filterData['filterPeriod']) && ! empty($filterData['filterPeriod'])) {
            // Handle string format: "01/01/2025 - 31/12/2025"
            [$start, $end] = explode(' - ', $filterData['filterPeriod']);
            $startDate = Carbon::createFromFormat('d/m/Y', trim($start))->startOfDay();
            $endDate = Carbon::createFromFormat('d/m/Y', trim($end))->endOfDay();
        }

        // Build a base receipt query with common filters
        $baseReceiptQuery = Receipt::query()
            ->whereBetween('created_at', [$startDate, $endDate]);

        // Apply time filters if set
        if (! empty($filterData['filterFromHour'])) {
            $fromTime = Carbon::parse($filterData['filterFromHour'])->format('H:i:s');
            $baseReceiptQuery->whereRaw('TIME(created_at) >= ?', [$fromTime]);
        }

        if (! empty($filterData['filterToHour'])) {
            $toTime = Carbon::parse($filterData['filterToHour'])->format('H:i:s');
            $baseReceiptQuery->whereRaw('TIME(created_at) <= ?', [$toTime]);
        }

        // Apply staff filter if set
        if (isset($filterData['filterStaff']) && ! empty($filterData['filterStaff'])) {
            $staffIds = array_values($filterData['filterStaff']);
            $baseReceiptQuery->whereIn('staff_id', $staffIds);
        }

        // Apply outlet filter if set
        if (isset($filterData['filterOutlet']) && ! empty($filterData['filterOutlet'])) {
            $outletIds = is_array($filterData['filterOutlet']) ? array_values($filterData['filterOutlet']) : [$filterData['filterOutlet']];
            $baseReceiptQuery->whereIn('outlet_id', $outletIds);
        } else {
            // Ensure receipts are associated with an outlet
            $baseReceiptQuery->whereHas('outlet');
        }

        // Apply order option filter if set
        if (isset($filterData['filterOrderOption']) && ! empty($filterData['filterOrderOption'])) {
            $ids = is_array($filterData['filterOrderOption']) ? array_values($filterData['filterOrderOption']) : [$filterData['filterOrderOption']];
            $baseReceiptQuery->whereIn('order_option_id', $ids);
        }

        // Apply pos device filter if set
        if (isset($filterData['filterPosDevice']) && ! empty($filterData['filterPosDevice'])) {
            $ids = is_array($filterData['filterPosDevice']) ? array_values($filterData['filterPosDevice']) : [$filterData['filterPosDevice']];
            $baseReceiptQuery->whereIn('pos_device_id', $ids);
        }

        if (isset($filterData['filterCustomer']) && count($filterData['filterCustomer']) > 0) {
            $ids = is_array($filterData['filterCustomer']) ? array_values($filterData['filterCustomer']) : [$filterData['filterCustomer']];
            $baseReceiptQuery->whereIn('customer_id', $ids);
        }

        // Get all receipts and process them
        $receipts = $baseReceiptQuery->get();

        $paymentData = [];

        foreach ($receipts as $receipt) {
            $isNormal = $receipt->receipt_status == ReceiptStatusEnum::Normal()->value;
            $isRefunded = $receipt->receipt_status == ReceiptStatusEnum::Refunded()->value;

            // Handle split payments
            if ($receipt->payment_type === 'Split Payment' && !empty($receipt->split_amount)) {
                $splitData = is_string($receipt->split_amount)
                    ? json_decode($receipt->split_amount, true)
                    : $receipt->split_amount;

                if (isset($splitData['payments']) && is_array($splitData['payments'])) {
                    foreach ($splitData['payments'] as $payment) {
                        $paymentTypeName = $payment['payment_type'] ?? 'Unknown';
                        $amount = $payment['amount'] ?? 0;

                        if (!isset($paymentData[$paymentTypeName])) {
                            $paymentData[$paymentTypeName] = [
                                'name' => $paymentTypeName,
                                'payment_transactions' => 0,
                                'payment_amount' => 0,
                                'refund_transactions' => 0,
                                'refund_amount' => 0,
                                'net_amount' => 0,
                            ];
                        }

                        if ($isNormal) {
                            $paymentData[$paymentTypeName]['payment_transactions']++;
                            $paymentData[$paymentTypeName]['payment_amount'] += $amount;
                            $paymentData[$paymentTypeName]['net_amount'] += ($receipt->net_sale * $amount / $receipt->payable_amount);
                        } elseif ($isRefunded) {
                            $paymentData[$paymentTypeName]['refund_transactions']++;
                            $paymentData[$paymentTypeName]['refund_amount'] += $amount;
                        }
                    }
                }
            } else {
                // Handle regular (non-split) payments
                $paymentTypeName = $receipt->payment_type ?? 'Unknown';

                if (!isset($paymentData[$paymentTypeName])) {
                    $paymentData[$paymentTypeName] = [
                        'name' => $paymentTypeName,
                        'payment_transactions' => 0,
                        'payment_amount' => 0,
                        'refund_transactions' => 0,
                        'refund_amount' => 0,
                        'net_amount' => 0,
                    ];
                }

                if ($isNormal) {
                    $paymentData[$paymentTypeName]['payment_transactions']++;
                    $paymentData[$paymentTypeName]['payment_amount'] += $receipt->payable_amount;
                    $paymentData[$paymentTypeName]['net_amount'] += $receipt->net_sale;
                } elseif ($isRefunded) {
                    $paymentData[$paymentTypeName]['refund_transactions']++;
                    $paymentData[$paymentTypeName]['refund_amount'] += $receipt->payable_amount;
                }
            }
        }

        // Convert to collection and sort by name
        $collection = collect($paymentData)->sortBy('name')->values();

        // Return a query builder that returns our processed data
        return new class($collection) {
            private $data;

            public function __construct($data)
            {
                $this->data = $data;
            }

            public function get()
            {
                return $this->data->map(function ($item) {
                    return (object) $item;
                });
            }

            public function paginate($perPage = 15)
            {
                return new \Illuminate\Pagination\LengthAwarePaginator(
                    $this->data->map(fn($item) => (object) $item),
                    $this->data->count(),
                    $perPage,
                    1
                );
            }
        };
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
            ->emptyStateHeading('No transactions yet.')
            ->defaultKeySort(false)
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
