<?php

namespace App\Filament\Customer\Resources\Timecards;

use App\Filament\Customer\Resources\Timecards\Pages\ListTimecards;
use App\Filament\Customer\Resources\TimecardResource\Pages;
use App\Models\Staff;
use App\Models\StaffSession;
use App\Models\Timecard;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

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
            ->recordActions([
                Action::make('clock_out')
                    ->label('Clock Out')
                    ->icon('heroicon-o-stop-circle')
                    ->color('danger')
                    ->visible(fn (Timecard $record): bool => $record->clock_out === null)
                    ->requiresConfirmation()
                    ->modalHeading('Clock Out')
                    ->modalDescription('Enter the time the staff member clocked out.')
                    ->modalSubmitActionLabel('Clock Out')
                    ->form([
                        DatePicker::make('clock_out_date')
                            ->label('Clock Out Date')
                            ->default(fn (): string => now()->toDateString())
                            ->maxDate(now())
                            ->required(),
                        TimePicker::make('clock_out_time')
                            ->label('Clock Out Time')
                            ->seconds(false)
                            ->default(fn (): string => now()->format('H:i'))
                            ->required()
                            ->helperText(fn (Timecard $record): string => 'Clocked in at '.Carbon::parse($record->clock_in)->format('d-m-Y H:i')),
                    ])
                    ->action(function (Timecard $record, array $data): void {
                        DB::transaction(function () use ($record, $data): void {
                            $timecard = Timecard::query()
                                ->whereKey($record->getKey())
                                ->lockForUpdate()
                                ->firstOrFail();

                            if ($timecard->clock_out !== null) {
                                return;
                            }

                            $clockIn = Carbon::parse($timecard->clock_in);
                            $clockOut = Carbon::parse($data['clock_out_date'])
                                ->setTimeFromTimeString($data['clock_out_time']);

                            if (! $clockOut->isAfter($clockIn)) {
                                throw ValidationException::withMessages([
                                    'clock_out_time' => 'Clock out time must be after the clock in time.',
                                ]);
                            }

                            if ($clockOut->isFuture()) {
                                throw ValidationException::withMessages([
                                    'clock_out_time' => 'Clock out date and time cannot be in the future.',
                                ]);
                            }

                            $timecard->clock_out = $clockOut;
                            $timecard->total_hour = 0;
                            $timecard->save();

                            Staff::query()
                                ->whereKey($timecard->staff_id)
                                ->lockForUpdate()
                                ->update(['current_shift_id' => null]);

                            StaffSession::query()
                                ->active()
                                ->where('staff_id', $timecard->staff_id)
                                ->lockForUpdate()
                                ->get()
                                ->each(function (StaffSession $session): void {
                                    $session->forceFill(['released_at' => now()])->save();

                                    if ($session->personal_access_token_id !== null) {
                                        PersonalAccessToken::query()
                                            ->whereKey($session->personal_access_token_id)
                                            ->update(['expires_at' => now()]);
                                    }
                                });
                        });

                        Notification::make()
                            ->title('Clocked out and POS session released successfully')
                            ->success()
                            ->send();
                    }),
            ])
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
