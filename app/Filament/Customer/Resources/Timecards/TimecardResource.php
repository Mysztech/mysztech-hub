<?php

namespace App\Filament\Customer\Resources\Timecards;

use App\Filament\Customer\Resources\Timecards\Pages\ListTimecards;
use App\Filament\Customer\Resources\TimecardResource\Pages;
use App\Models\Timecard;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TimecardResource extends Resource
{
    protected static ?string $model = Timecard::class;

    protected static string | \UnitEnum | null $navigationGroup = 'Employee';
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-clock';
    protected static ?string $navigationLabel = "Attendance";
    protected static ?string $modelLabel = "Attendance Record";

    // public static function form(Form $form): Form
    // {
    //     return $form
    //         ->schema([
    //             Forms\Components\Select::make('staff_id')->nullable()->label('Staff')->relationship('Staff', 'id'),
    //             Forms\Components\Select::make('outlet_id')->nullable()->label('Outlet')->relationship('Outlet', 'name'),
    //             Forms\Components\Select::make('shift_id')->nullable()->label('Shift')->relationship('Shift', 'name'),
    //             Forms\Components\DateTimePicker::make('clock_in')->time()->label('Clock_in'),
    //             Forms\Components\DateTimePicker::make('clock_out')->time()->label('Clock_out'),
    //             Forms\Components\TextInput::make('total_hour')->numeric()->label('Total_hour'),
    //         ]);
    // }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('no')
                    ->rowIndex(),

                TextColumn::make('staff.user.name')->label('Staff')->searchable()->sortable(),
                TextColumn::make('outlet.name')->label('Outlet')->sortable(),
                TextColumn::make('clock_in')->label('Clock In')->dateTime('d-m-Y H:i:s'),
                TextColumn::make('clock_out')->label('Clock Out')->dateTime('d-m-Y H:i:s'),
                TextColumn::make('hour_value')->label('Total Hour')
            ])
            ->filters([
                SelectFilter::make('Outlet')
                    ->relationship('outlet', 'name')
                    ->native(false),
            ])
            ->recordActions([])
            ->toolbarActions([])
            ->defaultSort('updated_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTimecards::route('/'),
            // 'create' => Pages\CreateTimecard::route('/create'),
            // 'edit' => Pages\EditTimecard::route('/{record}/edit'),
        ];
    }
}
