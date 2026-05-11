<?php

namespace App\Filament\Admin\Resources\Companies;

use App\Filament\Admin\Resources\Companies\Pages\CreateCompany;
use App\Filament\Admin\Resources\Companies\Pages\EditCompany;
use App\Filament\Admin\Resources\Companies\Pages\ListCompanies;
use App\Filament\Admin\Resources\Companies\RelationManagers\AccessControlRelationManager;
use App\Filament\Admin\Resources\Companies\RelationManagers\RoleGroupsRelationManager;
use App\Filament\Admin\Resources\Companies\RelationManagers\StaffsRelationManager;
use App\Filament\Components\OtpInput;
use App\Helper;
use App\Models\Company;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;

class CompanyResource extends Resource
{
    protected static ?string $model = Company::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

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
                            ->dehydrateStateUsing(fn (?string $state) => $state === null ? $state : strtoupper($state))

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
                            ->suffixAction(
                                Action::make('generateKey')
                                    ->icon('heroicon-m-arrow-path-rounded-square')
                                    ->action(function (Set $set, $state) {
                                        $key = Helper::GenerateLicenseKey(5, 4);
                                        while (Company::where('license_key', $key)->exists()) {
                                            $key = Helper::GenerateLicenseKey(5, 4);
                                        }
                                        $set('license_key', $key);
                                    })
                            ),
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
                TextColumn::make('name')->sortable()->searchable(),
                TextColumn::make('license_key')
                    // ->formatStateUsing(fn(string $state) => explode('-', $state)[0] . '-XXXXX-XXXXX-' . explode('-', $state)[3])
                    ->copyable()->searchable(),
                TextColumn::make('registeredByAdmin.name')
                    ->label('Registered By')
                    ->placeholder('N/A')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->date('d M Y'),
                TextColumn::make('updated_at')
                    ->date('d M Y'),
                // Tables\Columns\TextColumn::make('locale')->searchable(),
            ])
            ->filters([])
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

    public static function getRelations(): array
    {
        return [
            AccessControlRelationManager::class,
            StaffsRelationManager::class,
            RoleGroupsRelationManager::class,
        ];
    }
}
