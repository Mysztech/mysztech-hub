<?php

namespace App\Filament\Customer\Widgets;

use App\Enums\ReceiptStatusEnum;
use App\Models\Shift;
use App\Services\CloseShiftService;
use App\Support\HourWindow;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget as BaseWidget;

class ShiftsListTable extends BaseWidget
{
    use InteractsWithPageFilters;

    protected int|string|array $columnSpan = 'full';

    public static function generateQuery($filterData)
    {

        $query = Shift::query();
        $year = $filterData['filterYear'] ?? Carbon::now()->year;

        if (isset($filterData['filterPeriod']) && $filterData['filterPeriod'] != $year) {
            // Handle when filterPeriod is an array (from DateRangePicker)
            if (is_array($filterData['filterPeriod']) && isset($filterData['filterPeriod']['start']) && isset($filterData['filterPeriod']['end'])) {
                $periodStart = $filterData['filterPeriod']['start'];
                $periodEnd = $filterData['filterPeriod']['end'];
            } else {
                // Handle when filterPeriod is a string (legacy format)
                $period = explode(' - ', $filterData['filterPeriod']);
                $periodStart = str_replace('/', '-', $period[0]);
                $periodEnd = str_replace('/', '-', $period[1]);
            }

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
            $filterData['filterFromHour'] ?? null,
            $filterData['filterToHour'] ?? null,
        );

        if (isset($filterData['filterOutlet']) && count($filterData['filterOutlet']) > 0) {
            $query = $query->whereIn('outlet_id', $filterData['filterOutlet']);
        }

        if (isset($filterData['filterOpenedBy']) && count($filterData['filterOpenedBy']) > 0) {
            $query = $query->whereIn('opened_by', $filterData['filterOpenedBy']);
        }

        if (isset($filterData['filterClosedBy']) && count($filterData['filterClosedBy']) > 0) {
            $query = $query->whereIn('closed_by', $filterData['filterClosedBy']);
        }

        if (isset($filterData['filterPosDevice']) && count($filterData['filterPosDevice']) > 0) {
            $query = $query->whereIn('pos_device_id', $filterData['filterPosDevice']);
        }

        return $query->orderBy('created_at', 'desc');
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
            ->recordActions([
                ViewAction::make()
                    ->slideOver()
                    ->modalHeading('Shift Report')
                    ->modalWidth(Width::Medium)
                    ->modalContent(fn ($record) => view(
                        'filament.customer.actions.shift-report',
                        ['record' => $record],
                    ))
                    ->extraModalFooterActions([
                        Action::make('close_shift')
                            ->label('Close Shift')
                            ->icon('heroicon-o-lock-closed')
                            ->color('danger')
                            ->visible(fn (Shift $record) => $record->closed_at === null)
                            ->modalHeading('Close Shift')
                            ->modalDescription('Closing the shift will reconcile the cash drawer against this shift\'s sales and cannot be undone.')
                            ->modalSubmitActionLabel('Close Shift')
                            ->form([
                                TextInput::make('actual_cash')
                                    ->label('Actual Cash Amount')
                                    ->numeric()
                                    ->minValue(0)
                                    ->prefix('RM')
                                    ->required(),
                            ])
                            ->action(function (Shift $record, array $data, CloseShiftService $closeShiftService) {
                                $closeShiftService->close($record, (float) $data['actual_cash']);

                                Notification::make()
                                    ->title('Shift closed successfully')
                                    ->success()
                                    ->send();
                            }),

                        Action::make('recalculate_shift')
                            ->label('Recalculate')
                            ->icon('heroicon-o-arrow-path')
                            ->color('gray')
                            ->visible(fn (Shift $record) => $record->closed_at !== null)
                            ->requiresConfirmation()
                            ->modalHeading('Recalculate Shift')
                            ->modalDescription('This will recompute the sales summary and expected cash from the shift\'s current data, keeping the recorded actual cash amount.')
                            ->modalSubmitActionLabel('Recalculate')
                            ->action(function (Shift $record, CloseShiftService $closeShiftService) {
                                $closeShiftService->recalculate($record);

                                Notification::make()
                                    ->title('Shift recalculated successfully')
                                    ->success()
                                    ->send();
                            }),
                    ]),
            ])
            ->query(fn () => $this->queryData())
            // ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No shifts found')
            // ->poll('5s')
            ->columns([

                TextColumn::make('index')
                    ->rowIndex()
                    ->label('#'),

                TextColumn::make('posDevice.name')
                    ->searchable()
                    ->wrap()
                    ->label('POS'),

                TextColumn::make('created_at')
                    ->label('Opening Time')
                    ->wrap()
                    ->date('d/m/Y H:i A'),

                TextColumn::make('closed_at')
                    ->label('Closing Time')
                    ->wrap()
                    ->date('d/m/Y H:i A'),

                TextColumn::make('expected_cash')
                    ->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    )
                    ->prefix('RM ')
                    ->label('Expected Cash Amount'),

                TextColumn::make('actual_cash')
                    ->label('Actual Cash Amount')
                    ->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    )
                    ->prefix('RM '),

                TextColumn::make('short_cash')
                    ->label('Difference')
                    ->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    )
                    ->prefix('RM '),

                TextColumn::make('total_cash_rounding')
                    ->label('Total Roundings')
                    ->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    )
                    ->prefix('RM ')
                    ->getStateUsing(fn ($record) => $record->total_cash_rounding),

            ])->filters([
                // SelectFilter::make('receipt_status')
                //     ->native(false)
                //     ->options(ReceiptStatusEnum::toArray()),
            ], layout: FiltersLayout::Dropdown);
    }
}
