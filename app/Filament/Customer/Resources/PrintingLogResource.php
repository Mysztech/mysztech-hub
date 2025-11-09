<?php

namespace App\Filament\Customer\Resources;

use Filament\Schemas\Schema;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\Width;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Group;
use App\Filament\Customer\Resources\PrintingLogResource\Pages\ListPrintingLogs;
use App\Enums\PrinterInterfaceEnum;
use App\Enums\PrintingLogStatusEnum;
use App\Filament\Customer\Resources\PrintingLogResource\Pages;
use App\Filament\Customer\Resources\PrintingLogResource\RelationManagers;
use App\Models\PrintingLog;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Filters\Filter;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;

class PrintingLogResource extends Resource
{
    protected static ?string $model = PrintingLog::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-printer';

    protected static string | \UnitEnum | null $navigationGroup = 'Logs';

    protected static bool $isDiscovered = false;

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
                    ->label('Printed at')
                    ->sortable()
                    ->date('d-m-Y h:i A'),

                TextColumn::make('printer_name')->sortable()->searchable(),
                TextColumn::make('printer_model')->sortable()->searchable(),
                TextColumn::make('printer_ip')->sortable()->searchable(),
                TextColumn::make('printer_interface')
                    ->formatStateUsing(fn($state) => PrinterInterfaceEnum::from($state)->label)
                    ->searchable()
                    ->label('Interface')
                    ->sortable(),
                TextColumn::make('pos_device_name')
                    ->label('Pos device')->sortable()->searchable(),
                TextColumn::make('staff_name')->sortable()->searchable(),
                TextColumn::make('shift_start_at')
                    ->label('Shift')
                    ->sortable(),

                TextColumn::make('status')
                    ->formatStateUsing(fn($state) => PrintingLogStatusEnum::from($state)->label)
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        (string) PrintingLogStatusEnum::Success()->value => 'success',
                        (string) PrintingLogStatusEnum::Failed()->value => 'danger',
                    })->sortable()

            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(PrintingLogStatusEnum::toArray())
                    ->native(false),

                SelectFilter::make('printer_interface')
                    ->options(PrinterInterfaceEnum::toArray())
                    ->label('Interface')
                    ->native(false),

                SelectFilter::make('pos_device_name')
                    ->options(PrintingLog::pluck('pos_device_name', 'pos_device_name')->toArray())
                    ->multiple()
                    ->label('Pos device')
                    ->native(false),

                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('printed_from'),
                        DatePicker::make('printed_until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['printed_from'],
                                fn(Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['printed_until'],
                                fn(Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    })
            ])
            ->recordActions([
                // Tables\Actions\EditAction::make(),
                ViewAction::make()
                    ->slideOver()
                    ->modalWidth(Width::Medium)
                    ->schema([
                        Section::make('Printer')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('printer_name'),
                                TextEntry::make('printer_model'),
                                TextEntry::make('printer_ip'),
                                TextEntry::make('printer_interface')
                                    ->formatStateUsing(fn($state) => PrinterInterfaceEnum::from($state)->label),
                            ]),
                        Group::make([
                            TextEntry::make('pos_device_name'),
                            TextEntry::make('staff_name')->label('Staff'),
                            TextEntry::make('status')->formatStateUsing(fn($state) => PrintingLogStatusEnum::from($state)->label)
                                ->badge()
                                ->color(fn(string $state): string => match ($state) {
                                    (string) PrintingLogStatusEnum::Success()->value => 'success',
                                    (string) PrintingLogStatusEnum::Failed()->value => 'danger',
                                }),
                            TextEntry::make('shift_start_at')->label('Shift'),
                            TextEntry::make('created_at')->label('Printed at'),
                        ])
                            ->columns(2),
                        TextEntry::make('reason'),
                        // ...
                    ]),
            ])
            ->toolbarActions([
                // Tables\Actions\BulkActionGroup::make([
                //     Tables\Actions\DeleteBulkAction::make(),
                // ]),
            ]);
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
            'index' => ListPrintingLogs::route('/'),
            // 'create' => Pages\CreatePrintingLog::route('/create'),
            // 'edit' => Pages\EditPrintingLog::route('/{record}/edit'),
        ];
    }
}
