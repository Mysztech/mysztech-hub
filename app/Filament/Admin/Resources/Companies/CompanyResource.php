<?php

namespace App\Filament\Admin\Resources\Companies;

use App\Filament\Admin\Resources\Companies\Pages\CreateCompany;
use App\Filament\Admin\Resources\Companies\Pages\EditCompany;
use App\Filament\Admin\Resources\Companies\Pages\ListCompanies;
use App\Filament\Admin\Resources\Companies\RelationManagers\OutletsRelationManager;
use App\Filament\Admin\Resources\Companies\RelationManagers\RoleGroupsRelationManager;
use App\Filament\Admin\Resources\Companies\RelationManagers\StaffsRelationManager;
use App\Filament\Components\OtpInput;
use App\Helper;
use App\Models\Company;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Picqer\Barcode\BarcodeGeneratorPNG;

class CompanyResource extends Resource
{
    protected static ?string $model = Company::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    // protected static string|\UnitEnum|null $navigationGroup = 'Company Management';

    protected static ?int $navigationSort = 0;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make('Company Details')
                    ->schema([

                        TextInput::make('name')->label('Name')
                            ->columnSpanFull()
                            ->required()
                            ->placeholder('Ex: Company A'),

                        Select::make('world_country_id')
                            ->label('Country')
                            ->native(false)
                            ->required()
                            ->options([
                                57 => 'Singapore',
                                81 => 'Indonesia',
                                87 => 'Malaysia',
                            ]),

                        TextInput::make('license_key')->label('License Key')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->placeholder('Ex: xxxxx-xxxxx-xxxxx-xxxxx')
                            ->mask('*****-*****-*****-*****')
                            ->live(onBlur: false)
                            // ->afterStateUpdated(function (Set $set, $state) {
                            //     // Force uppercase as the user types
                            //     $set('license_key', strtoupper((string) $state));
                            // })
                            ->extraInputAttributes(['class' => 'uppercase'])
                            ->dehydrateStateUsing(fn (?string $state) => Helper::normalizeLicenseKey($state))
                            ->rule('regex:/^[A-Za-z0-9]{5}(?:-[A-Za-z0-9]{5}){3}$/')
                            ->validationMessages([
                                'regex' => 'License key must use four groups of five letters or numbers (for example, ABCDE-FGHIJ-KLMNO-PQRST).',
                            ])

                            // ->live(onBlur: false)
                            // ->afterStateUpdated(function (Set $set, $state) {
                            //     // Normalize: keep only letters/numbers, upper-case
                            //     $normalized = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $state ?? ''));

                            //     // Chunk into groups of 5 and join with dashes (limit to 4 groups)
                            //     $groups = str_split($normalized, 5);
                            //     $groups = array_slice($groups, 0, 4);
                            //     $formatted = implode('-', $groups);

                            //     $set('license_key', $formatted);
                            // })
                            // ->rule('regex:/^[A-Z0-9]{5}(-[A-Z0-9]{5}){3}$/')
                            // ->validationMessages([
                            //     'regex' => 'License key must be in the format xxxxx-xxxxx-xxxxx-xxxxx (A-Z, 0-9).',
                            // ])
                            // ->dehydrateStateUsing(function (?string $state) {
                            //     // Ensure stored value keeps dashes
                            //     if ($state === null) return $state;
                            //     $normalized = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $state));
                            //     $groups = str_split($normalized, 5);
                            //     $groups = array_slice($groups, 0, 4);
                            //     return implode('-', $groups);
                            // })
                            ->suffixActions([
                                Action::make('generateKey')
                                    ->icon('heroicon-m-arrow-path-rounded-square')
                                    ->action(function (Set $set, $state) {
                                        $key = Helper::GenerateLicenseKey(5, 4);
                                        while (Company::where('license_key', $key)->exists()) {
                                            $key = Helper::GenerateLicenseKey(5, 4);
                                        }
                                        $set('license_key', $key);
                                    }),
                                Action::make('downloadBarcode')
                                    ->icon('heroicon-o-arrow-down-tray')
                                    ->label('Download Barcode')
                                    ->action(function ($state, $get) {
                                        $licenseKey = Helper::normalizeLicenseKey($state);

                                        if (! Helper::isValidLicenseKey($licenseKey)) {
                                            Notification::make()
                                                ->title('Invalid license key')
                                                ->body('Enter a licence key in the format ABCDE-FGHIJ-KLMNO-PQRST before downloading its barcode.')
                                                ->warning()
                                                ->send();

                                            return;
                                        }

                                        $generator = new BarcodeGeneratorPNG;
                                        $barcode = $generator->getBarcode($licenseKey, $generator::TYPE_CODE_128, 3, 80);
                                        $barcodeBase64 = base64_encode($barcode);

                                        $companyName = $get('name') ?: 'Company';

                                        $pdf = Pdf::loadView('pdf.license-barcode', [
                                            'licenseKey' => $licenseKey,
                                            'barcodeBase64' => $barcodeBase64,
                                            'date' => now()->format('F d, Y'),
                                            'companyName' => $companyName,
                                        ]);

                                        $companyName = preg_replace('/[^A-Za-z0-9\-\s]/', '', $companyName);
                                        $companyName = trim($companyName);

                                        $filename = 'License Key - '.$companyName.'.pdf';

                                        return response()->streamDownload(function () use ($pdf) {
                                            echo $pdf->output();
                                        }, $filename);
                                    }),
                            ]),

                        Toggle::make('realtime_sync_enabled')
                            ->label('Realtime Sync')
                            ->helperText('When off, no Pusher/broadcast events are triggered for this company\'s POS devices.')
                            ->default(true)
                            ->visibleOn('edit')
                            ->columnSpanFull(),

                        Section::make('POS & Outlet Limits')
                            ->description('Leave a limit empty to allow unlimited records for this company.')
                            // Resellers are scoped to companies they registered, so they may
                            // manage the capacity limits for only those companies.
                            ->visible(fn (): bool => auth('admin')->check())
                            ->schema([
                                TextInput::make('outlet_limit')
                                    ->label('Outlet Limit')
                                    ->numeric()
                                    ->minValue(0)
                                    ->placeholder('Unlimited')
                                    ->helperText('Maximum outlets this company can create. Use 0 to prevent new outlets.'),

                                TextInput::make('pos_device_limit')
                                    ->label('POS Device Limit')
                                    ->numeric()
                                    ->minValue(0)
                                    ->placeholder('Unlimited')
                                    ->helperText('Maximum POS devices across every outlet. Use 0 to prevent new devices.'),
                            ]),
                    ]),

                Section::make('Login Details')
                    ->visibleOn('create')
                    ->schema([
                        TextInput::make('username')
                            ->label('Name')
                            ->placeholder('Ex: John Doe')
                            ->required(),

                        TextInput::make('email')
                            ->placeholder('example@email.com')
                            ->email()
                            ->unique('users', 'email', ignoreRecord: true)
                            ->required(),

                        TextInput::make('password')
                            ->required()
                            ->confirmed()
                            ->password()
                            ->placeholder('Ex: secret123')
                            ->dehydrateStateUsing(fn (string $state): string => Hash::make($state))
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->revealable(),

                        TextInput::make('password_confirmation')
                            ->placeholder('Ex: secret123')
                            ->password()
                            ->revealable(),

                        TextInput::make('phone_no')
                            ->placeholder('Ex: 123456')
                            ->tel(),

                        OtpInput::make('pin')
                            ->numberInput(6)
                            // ->unique('staff', column: 'pin', ignoreRecord: true)
                            // ->validationMessages([
                            //     'unique' => 'The pin has already been taken.',
                            // ])
                            ->live()
                            ->required()
                            ->label('POS Pin'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->wrap()->sortable()->searchable(),
                TextColumn::make('outlet_capacity')
                    ->label('Outlets')
                    ->badge()
                    ->state(fn (Company $record): string => $record->outlets_count.' / '.($record->outlet_limit ?? 'Unlimited'))
                    ->color(fn (Company $record): string => $record->outlet_limit !== null && $record->outlets_count > $record->outlet_limit ? 'danger' : 'gray'),
                TextColumn::make('pos_device_capacity')
                    ->label('POS Devices')
                    ->badge()
                    ->state(fn (Company $record): string => $record->pos_devices_count.' / '.($record->pos_device_limit ?? 'Unlimited'))
                    ->color(fn (Company $record): string => $record->pos_device_limit !== null && $record->pos_devices_count > $record->pos_device_limit ? 'danger' : 'gray'),
                TextColumn::make('license_key')
                    // ->formatStateUsing(fn(string $state) => explode('-', $state)[0] . '-XXXXX-XXXXX-' . explode('-', $state)[3])
                    ->copyable()->searchable(),
                TextColumn::make('registeredByAdmin.name')
                    ->label('Registered By')
                    ->searchable()
                    ->placeholder('N/A')
                    ->sortable(),
                TextColumn::make('accessControl.start_date')
                    ->label('Start Date')
                    ->date('d M Y')
                    ->placeholder('N/A')
                    ->formatStateUsing(function ($state, $record) {
                        if ($record->accessControl && $record->accessControl->is_active && $state) {
                            return $state->format('d M Y');
                        }

                        return 'N/A';
                    })
                    ->sortable(),
                TextColumn::make('accessControl.end_date')
                    ->label('End Date')
                    ->date('d M Y')
                    ->placeholder('N/A')
                    ->sortable()
                    ->formatStateUsing(function ($state, $record) {
                        if ($record->accessControl && $record->accessControl->is_active && $state) {
                            return $state->format('d M Y');
                        }

                        return 'N/A';
                    })
                    ->sortable(),
                TextColumn::make('accessControl.is_banned')
                    ->label('Banned')
                    ->badge()
                    ->sortable()
                    ->color(fn (bool $state): string => match ($state) {
                        true => 'danger',
                        false => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (bool $state): string => match ($state) {
                        true => 'Yes',
                        false => 'No',
                        default => 'N/A',
                    }),
                TextColumn::make('realtime_sync_enabled')
                    ->label('Realtime Sync')
                    ->badge()
                    ->sortable()
                    ->color(fn (bool $state): string => match ($state) {
                        true => 'success',
                        false => 'gray',
                    })
                    ->formatStateUsing(fn (bool $state): string => match ($state) {
                        true => 'On',
                        false => 'Off',
                    }),
                TextColumn::make('created_at')
                    ->date('d M Y'),

                // Tables\Columns\TextColumn::make('locale')->searchable(),
            ])
            ->filters([
                SelectFilter::make('is_banned')
                    ->label('Banned Status')
                    ->options([
                        'yes' => 'Banned',
                        'no' => 'Not Banned',
                    ])
                    ->query(function (Builder $query, array $data) {
                        return $query->when(
                            $data['value'] === 'yes',
                            fn (Builder $query) => $query->whereHas('accessControl', fn ($q) => $q->where('is_banned', true)),
                        )->when(
                            $data['value'] === 'no',
                            fn (Builder $query) => $query->whereHas('accessControl', fn ($q) => $q->where('is_banned', false)),
                        );
                    }),
                SelectFilter::make('is_active')
                    ->label('Active Status')
                    ->options([
                        'yes' => 'Active',
                        'no' => 'Inactive',
                    ])
                    ->query(function (Builder $query, array $data) {
                        return $query->when(
                            $data['value'] === 'yes',
                            fn (Builder $query) => $query->whereHas('accessControl', fn ($q) => $q->where('is_active', true)),
                        )->when(
                            $data['value'] === 'no',
                            fn (Builder $query) => $query->whereHas('accessControl', fn ($q) => $q->where('is_active', false)),
                        );
                    }),
                Filter::make('start_date')
                    ->form([
                        DatePicker::make('start_from')
                            ->label('Start Date From'),
                        DatePicker::make('start_until')
                            ->label('Start Date Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['start_from'],
                                fn (Builder $query, $date): Builder => $query->whereHas('accessControl', fn ($q) => $q->whereDate('start_date', '>=', $date)),
                            )
                            ->when(
                                $data['start_until'],
                                fn (Builder $query, $date): Builder => $query->whereHas('accessControl', fn ($q) => $q->whereDate('start_date', '<=', $date)),
                            );
                    }),
                Filter::make('end_date')
                    ->form([
                        DatePicker::make('end_from')
                            ->label('End Date From'),
                        DatePicker::make('end_until')
                            ->label('End Date Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['end_from'],
                                fn (Builder $query, $date): Builder => $query->whereHas('accessControl', fn ($q) => $q->whereDate('end_date', '>=', $date)),
                            )
                            ->when(
                                $data['end_until'],
                                fn (Builder $query, $date): Builder => $query->whereHas('accessControl', fn ($q) => $q->whereDate('end_date', '<=', $date)),
                            );
                    }),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                // Tables\Actions\BulkActionGroup::make([
                //     Tables\Actions\DeleteBulkAction::make(),
                // ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCompanies::route('/'),
            'create' => CreateCompany::route('/create'),
            'edit' => EditCompany::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount(['outlets', 'posDevices']);
    }

    public static function getRelations(): array
    {
        return [
            StaffsRelationManager::class,
            RoleGroupsRelationManager::class,
            OutletsRelationManager::class,
        ];
    }
}
