<?php

namespace App\Filament\Customer\Widgets;

use App\Enums\ReceiptStatusEnum;
use App\Filament\Exports\SalesSummaryExporter;
use App\Models\Receipt;
use Carbon\Carbon;
use Filament\Actions\ExportAction;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget as BaseWidget;
use Filament\Tables\Columns\Summarizers\Sum;

class SalesSummaryTable extends BaseWidget
{
    use InteractsWithPageFilters;

    protected int|string|array $columnSpan = 'full';

    public static string $defaultDateDisplayFormat = 'd/m/Y';

    private function queryData()
    {

        $query = Receipt::query();
        $year = $this->pageFilters['filterYear'] ?? Carbon::now()->year;

        // Exclude cancelled and refunded receipts from the main query
        $query = $query->whereNotIn('receipt_status', [
            ReceiptStatusEnum::Cancelled()->value,
            ReceiptStatusEnum::Refunded()->value
        ]);

        if (isset($this->pageFilters['filterPeriod']) && $this->pageFilters['filterPeriod'] != $year) {
            $period = explode(' - ', $this->pageFilters['filterPeriod']);
            $periodStart = str_replace('/', '-', $period[0]);
            $periodEnd = str_replace('/', '-', $period[1]);
            $query = $query->whereBetween('created_at', [Carbon::parse($periodStart)->startOfDay(), Carbon::parse($periodEnd)->endOfDay()]);
        } else {
            $query = $query->whereYear('created_at', $year);
        }

        if (isset($this->pageFilters['filterFromHour'])) {
            $query = $query->whereTime('created_at', '>=', $this->pageFilters['filterFromHour']);
        }

        if (isset($this->pageFilters['filterToHour'])) {
            $query = $query->whereTime('created_at', '<=', $this->pageFilters['filterToHour']);
        }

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
                        )->label('')
                            ->query(fn($query) => $query->whereNotIn('receipt_status', [
                                ReceiptStatusEnum::Refunded()->value,
                                ReceiptStatusEnum::Cancelled()->value
                            ]))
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
                            ->query(fn($query) => $query->where('receipt_status', ReceiptStatusEnum::Refunded()->value)),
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
                        )
                            ->label('')
                            ->query(fn($query) => $query->whereNotIn('receipt_status', [
                                ReceiptStatusEnum::Refunded()->value,
                                ReceiptStatusEnum::Cancelled()->value
                            ]))
                    ]),



                TextColumn::make('adjusted_price')
                    ->toggleable()
                    ->label('Adjustments')
                    ->summarize([
                        Sum::make()->numeric(
                            decimalPlaces: 2,
                            decimalSeparator: '.',
                            thousandsSeparator: ',',
                        )
                            ->label('')
                            ->query(fn($query) => $query->whereNotIn('receipt_status', [
                                ReceiptStatusEnum::Refunded()->value,
                                ReceiptStatusEnum::Cancelled()->value
                            ]))
                    ]),



                TextColumn::make('net_sale')
                    ->toggleable()
                    ->summarize([
                        Sum::make()->numeric(
                            decimalPlaces: 2,
                            decimalSeparator: '.',
                            thousandsSeparator: ',',
                        )
                            ->label('')
                            ->query(fn($query) => $query->whereNotIn('receipt_status', [
                                ReceiptStatusEnum::Refunded()->value,
                                ReceiptStatusEnum::Cancelled()->value
                            ]))
                    ]),

                TextColumn::make('total_taxes')
                    ->toggleable()
                    ->label('Tax')
                    ->summarize([
                        Sum::make()->numeric(
                            decimalPlaces: 2,
                            decimalSeparator: '.',
                            thousandsSeparator: ',',
                        )
                            ->label('')
                            ->query(fn($query) => $query->whereNotIn('receipt_status', [
                                ReceiptStatusEnum::Refunded()->value,
                                ReceiptStatusEnum::Cancelled()->value
                            ]))
                    ]),

                TextColumn::make('cash')
                    ->state(fn($record) => $record->payable_amount)
                    ->toggleable()
                    ->label('Payable Amount')
                    ->alignCenter()
                    ->summarize([
                        Sum::make()
                            ->numeric(
                                decimalPlaces: 2,
                                decimalSeparator: '.',
                                thousandsSeparator: ',',
                            )
                            ->label('')
                            ->query(fn($query) => $query->whereNotIn('receipt_status', [
                                ReceiptStatusEnum::Refunded()->value,
                                ReceiptStatusEnum::Cancelled()->value
                            ]))
                    ]),

                TextColumn::make('cost')
                    ->toggleable()
                    ->summarize([
                        Sum::make()->numeric(
                            decimalPlaces: 2,
                            decimalSeparator: '.',
                            thousandsSeparator: ',',
                        )
                            ->label('')
                            ->query(fn($query) => $query->whereNotIn('receipt_status', [
                                ReceiptStatusEnum::Refunded()->value,
                                ReceiptStatusEnum::Cancelled()->value
                            ]))
                    ]),

                TextColumn::make('gross_profit')
                    ->toggleable()
                    ->summarize([
                        Sum::make()->numeric(
                            decimalPlaces: 2,
                            decimalSeparator: '.',
                            thousandsSeparator: ',',
                        )
                            ->label('')
                            ->query(fn($query) => $query->whereNotIn('receipt_status', [
                                ReceiptStatusEnum::Refunded()->value,
                                ReceiptStatusEnum::Cancelled()->value
                            ]))
                    ]),
            ])
            ->toolbarActions([
                ExportAction::make()
                    ->exporter(SalesSummaryExporter::class)
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('primary')
                    ->label('Export')
                    ->maxRows(100000),
            ]);
    }
}
