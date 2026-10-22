<?php

namespace App\Filament\Customer\Widgets;

use App\Enums\ReceiptStatusEnum;
use App\Models\Receipt;
use App\Support\HourWindow;
use Carbon\Carbon;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget as BaseWidget;

class SalesSummaryTable extends BaseWidget
{
    use InteractsWithPageFilters;

    protected int|string|array $columnSpan = 'full';

    public static string $defaultDateDisplayFormat = 'd/m/Y';

    private function queryData()
    {

        $query = Receipt::query();
        $year = $this->pageFilters['filterYear'] ?? Carbon::now()->year;

        // Cast to string: receipt_status is varchar on Postgres (enum()
        // migrates to varchar + check constraint there), which has no
        // `= integer` operator.
        $refundedStatus = (string) ReceiptStatusEnum::Refunded()->value;

        // Exclude cancelled and refunded receipts from the main query
        $query = $query->whereNotIn('receipt_status', [
            (string) ReceiptStatusEnum::Cancelled()->value,
            $refundedStatus,
        ]);

        if (isset($this->pageFilters['filterPeriod']) && $this->pageFilters['filterPeriod'] != $year) {
            $period = explode(' - ', $this->pageFilters['filterPeriod']);
            $periodStart = str_replace('/', '-', $period[0]);
            $periodEnd = str_replace('/', '-', $period[1]);
            $windowStart = Carbon::parse($periodStart);
            $windowEnd = Carbon::parse($periodEnd);
        } else {
            $windowStart = Carbon::createFromDate((int) $year, 1, 1);
            $windowEnd = Carbon::createFromDate((int) $year, 12, 31);
        }

        $query = HourWindow::apply(
            $query,
            'created_at',
            $windowStart,
            $windowEnd,
            $this->pageFilters['filterFromHour'] ?? null,
            $this->pageFilters['filterToHour'] ?? null,
        );

        if (isset($this->pageFilters['filterOutlet']) && count($this->pageFilters['filterOutlet']) > 0) {
            $query = $query->whereIn('outlet_id', $this->pageFilters['filterOutlet']);
        }

        if (isset($this->pageFilters['filterStaff']) && count($this->pageFilters['filterStaff']) > 0) {
            $query = $query->whereIn('staff_id', $this->pageFilters['filterStaff']);
        }

        if (isset($this->pageFilters['filterOrderOption']) && count($this->pageFilters['filterOrderOption']) > 0) {
            $query = $query->whereIn('order_option_id', $this->pageFilters['filterOrderOption']);
        }

        if (isset($this->pageFilters['filterPosDevice']) && count($this->pageFilters['filterPosDevice']) > 0) {
            $query = $query->whereIn('pos_device_id', $this->pageFilters['filterPosDevice']);
        }

        if (isset($this->pageFilters['filterCustomer']) && count($this->pageFilters['filterCustomer']) > 0) {
            $query = $query->whereIn('customer_id', $this->pageFilters['filterCustomer']);
        }

        return $query;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('')

            ->query(fn () => $this->queryData())
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No sales')
            ->groupsOnly()

            ->groups([
                Group::make('created_at')
                    ->date(),
            ])
            ->defaultGroup('created_at')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Date'),

                TextColumn::make('gross_sale')
                    ->toggleable()
                    ->summarize([
                        Sum::make()->numeric(
                            decimalPlaces: 2,
                            decimalSeparator: '.',
                            thousandsSeparator: ',',
                        )->label(''),
                    ]),

                TextColumn::make('payable_amount')
                    ->toggleable()
                    ->label('Refund')
                    ->summarize([
                        Sum::make()->numeric(
                            decimalPlaces: 2,
                            decimalSeparator: '.',
                            thousandsSeparator: ',',
                        )
                            ->label('')
                            ->query(fn ($query) => $query->where('receipt_status', (string) ReceiptStatusEnum::Refunded()->value)),
                        //  Count::make()->query(fn($query) => $query->where('receipt_status', ReceiptStatusEnum::Refunded()->value))
                    ]),

                TextColumn::make('total_discount')
                    ->toggleable()
                    ->label('Discount')
                    ->summarize([
                        Sum::make()->numeric(
                            decimalPlaces: 2,
                            decimalSeparator: '.',
                            thousandsSeparator: ',',
                        )->label(''),
                    ]),

                TextColumn::make('adjusted_price')
                    ->toggleable()
                    ->label('Adjustments')
                    ->summarize([
                        Sum::make()->numeric(
                            decimalPlaces: 2,
                            decimalSeparator: '.',
                            thousandsSeparator: ',',
                        )->label(''),
                    ]),

                TextColumn::make('net_sale')
                    ->toggleable()
                    ->summarize([
                        Sum::make()->numeric(
                            decimalPlaces: 2,
                            decimalSeparator: '.',
                            thousandsSeparator: ',',
                        )->label(''),
                    ]),

                TextColumn::make('total_taxes')
                    ->toggleable()
                    ->label('Tax')
                    ->summarize([
                        Sum::make()->numeric(
                            decimalPlaces: 2,
                            decimalSeparator: '.',
                            thousandsSeparator: ',',
                        )->label(''),
                    ]),

                TextColumn::make('payable_amount')
                    ->toggleable()
                    ->label('Payable Amount')
                    ->alignCenter()
                    ->summarize([
                        Sum::make()
                            ->numeric(
                                decimalPlaces: 2,
                                decimalSeparator: '.',
                                thousandsSeparator: ',',
                            )->label(''),
                    ]),

                TextColumn::make('cost')
                    ->toggleable()
                    ->summarize([
                        Sum::make()->numeric(
                            decimalPlaces: 2,
                            decimalSeparator: '.',
                            thousandsSeparator: ',',
                        )->label(''),
                    ]),

                TextColumn::make('gross_profit')
                    ->toggleable()
                    ->summarize([
                        Sum::make()->numeric(
                            decimalPlaces: 2,
                            decimalSeparator: '.',
                            thousandsSeparator: ',',
                        )->label(''),
                    ]),
            ]);
    }
}
