<?php

namespace App\Filament\Customer\Resources\CashDrawerLogs;

use Filament\Schemas\Schema;
use App\Filament\Customer\Resources\CashDrawerLogs\Pages\ListCashDrawerLogs;
use App\Models\CashDrawerLog;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CashDrawerLogResource extends Resource
{
    protected static ?string $model = CashDrawerLog::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-banknotes';

    protected static string | \UnitEnum | null $navigationGroup = 'Logs';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                //
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll('5s')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Open at')
                    ->sortable()
                    ->date('d-m-Y h:i A'),
                TextColumn::make('pos_device_name')
                    ->label('Pos device')->sortable()->searchable(),
                TextColumn::make('staff_name')->sortable()->searchable(),
                TextColumn::make('shift_start_at')
                    ->label('Shift')
                    ->sortable(),
                TextColumn::make('activity')->searchable(),
            ])
            ->filters([

                SelectFilter::make('pos_device_name')
                    ->multiple()
                    ->options(CashDrawerLog::pluck('pos_device_name', 'pos_device_name')->filter()->toArray())
                    ->label('Pos device')
                    ->native(false),

                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('from'),
                        DatePicker::make('until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'],
                                fn(Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['until'],
                                fn(Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    })
            ])
            ->recordActions([
                // Tables\Actions\EditAction::make(),
                // ViewAction::make()
                //     ->slideOver()
                //     ->modalWidth(MaxWidth::Medium)
                //     ->infolist([
                //         Section::make('Printer')
                //             ->columns(2)
                //             ->schema([
                //                 TextEntry::make('printer_name'),
                //                 TextEntry::make('printer_model'),
                //                 TextEntry::make('printer_ip'),
                //                 TextEntry::make('printer_interface')
                //                     ->formatStateUsing(fn($state) => PrinterInterfaceEnum::from($state)->label),
                //             ]),
                //         Group::make([
                //             TextEntry::make('pos_device_name'),
                //             TextEntry::make('staff_name')->label('Staff'),
                //             TextEntry::make('status')->formatStateUsing(fn($state) => PrintingLogStatusEnum::from($state)->label)
                //                 ->badge()
                //                 ->color(fn(string $state): string => match ($state) {
                //                     (string) PrintingLogStatusEnum::Success()->value => 'success',
                //                     (string) PrintingLogStatusEnum::Failed()->value => 'danger',
                //                 }),
                //             TextEntry::make('shift_start_at')->label('Shift'),
                //             TextEntry::make('created_at')->label('Printed at'),
                //         ])
                //             ->columns(2),
                //         TextEntry::make('reason'),
                // ...
                // ]),
            ])
            ->toolbarActions([]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCashDrawerLogs::route('/'),
            // 'create' => Pages\CreateCashDrawerLog::route('/create'),
            // 'edit' => Pages\EditCashDrawerLog::route('/{record}/edit'),
        ];
    }
}
