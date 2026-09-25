<?php

namespace App\Filament\Customer\Resources\PosDevices;

use App\Filament\Customer\Resources\PosDevices\Pages\ListPosDevices;
use App\Models\PosDevice;
use App\Support\DeletionImpact;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class PosDeviceResource extends Resource
{
    protected static ?string $model = PosDevice::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-device-tablet';

    protected static ?int $navigationSort = 30;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([

                Toggle::make('is_active')
                    // Only show if active (use original record state, not live state)
                    ->visible(function ($record, $operation) {
                        // Hide during creation
                        if ($operation === 'create') {
                            return false;
                        }

                        return true;
                    })
                    ->columnSpanFull()
                    ->label('Activated')
                    ->disabled(function ($get, $operation) {
                        if ($operation === 'edit') {
                            return $get('is_active') == false;
                        }

                        return false;
                    })
                    ->helperText('You can only deactivate active devices')
                    ->dehydrated(), // Ensure the field value is always included in form data

                TextInput::make('code')->label('Code')
                    ->placeholder('Ex: 001')
                    ->rules([
                        function ($record, $operation) {
                            return function (string $attribute, $value, $fail) use ($record) {
                                $ignoreId = $record?->id;

                                $exists = PosDevice::where('code', $value)
                                    ->whereHas('outlet', function ($query) {
                                        $query->where('company_id', Auth::user()->staff->company_id);
                                    })
                                    ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                                    ->exists();

                                if ($exists) {
                                    $fail('This code is already taken.');
                                }
                            };
                        },
                    ])
                    ->columnSpanFull()
                    ->required()
                    ->helperText('Unique code for this POS device to be used in the receipt number'),

                TextInput::make('name')->label('Name')
                    ->placeholder('Ex: POS Device A')
                    ->columnSpanFull()
                    ->required(),

                // Toggle::make('is_main_device')
                //     ->label('Main device')
                //     ->columnSpanFull()
                //     ->helperText('Mark this POS device as the primary/main device for the outlet'),

                Select::make('outlet_id')
                    ->required()
                    ->columnSpanFull()
                    ->label('Outlet')->relationship('outlet', 'name')
                    ->native(false),

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('no')
                    ->rowIndex(),
                TextColumn::make('code')
                    ->searchable()->sortable(),
                TextColumn::make('next_rn_receipt')
                    ->label('Next Receipt #')
                    ->sortable(),
                TextColumn::make('name')->grow()
                    ->wrap()->searchable()->sortable(),
                TextColumn::make('outlet.name')->searchable()->sortable(),
                TextColumn::make('is_main_device')
                    ->label('Main device')
                    ->formatStateUsing(fn ($state) => $state ? 'Yes' : 'No')
                    ->sortable(),
                TextColumn::make('is_active_label')
                    ->label('Active')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Inactive' => 'gray',
                        'Activated' => 'success',
                    }),

            ])
            ->filters([
                SelectFilter::make('outlet')
                    ->relationship('outlet', 'name')
                    ->searchable()
                    ->preload(),
                Filter::make('is_active')
                    ->label('Activated only')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->where('is_active', true)),
            ])
            ->recordActions([
                EditAction::make()
                    ->modalWidth(Width::Large)
                    ->successNotificationTitle('Pos device updated'),
                DeleteAction::make()
                    ->modalContent(fn ($record) => DeletionImpact::view($record, [
                        'g0' => [
                            'label' => 'Device data',
                            'relations' => [
                                'Shifts' => 'shifts',
                                'Printer settings' => 'printerSettings',
                                'Printing logs' => 'printingLogs',
                                'Cash drawer logs' => 'cashDrawerLogs',
                                'Error logs' => 'errorLogs',
                            ],
                        ],
                    ]))
                    ->successNotificationTitle('Pos device deleted')
                    ->requiresConfirmation()
                    ->modalHeading(fn ($record) => 'Delete '.$record->name.' pos device')
                    ->modalIcon('heroicon-o-trash')
                    ->modalDescription('Are you sure you\'d like to delete this pos device? This cannot be undone.')
                    ->modalSubmitActionLabel('Yes, delete it'),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPosDevices::route('/'),
        ];
    }
}
