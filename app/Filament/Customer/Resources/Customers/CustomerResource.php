<?php

namespace App\Filament\Customer\Resources\Customers;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Actions\EditAction;
use App\Filament\Customer\Resources\Customers\Pages\ListCustomers;
use App\Filament\Customer\Resources\Customers\Pages\CreateCustomer;
use App\Filament\Customer\Resources\Customers\Pages\EditCustomer;
use App\Filament\Customer\Resources\CustomerResource\Pages;
use App\Models\Customer;
use Filament\Forms;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Khsing\World\Models\City;
use Khsing\World\Models\Country;
use Khsing\World\Models\Division;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;


    protected static string | \UnitEnum | null $navigationGroup = 'Outlet';
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-user-group';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->placeholder('Ex: John Doe')
                            ->label('Name'),

                        TextInput::make('email')
                            ->placeholder('Ex: example@email.com')
                            ->email()
                            ->unique(column: 'email', ignoreRecord: true),

                        TextInput::make('phone_no')
                            ->placeholder('Ex: 0123456789')
                            ->tel()
                            ->unique(column: 'phone_no', ignoreRecord: true),

                        Textarea::make('address')
                            ->placeholder('Full address'),

                        TextInput::make('postcode')
                            ->placeholder('12345'),

                        Select::make('world_country_id')
                            ->label('Country')
                            ->default(87) //MY
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => Country::where('name', 'ilike', "%{$search}%")->limit(50)->pluck('name', 'id')->toArray())
                            ->getOptionLabelUsing(fn ($value): ?string => Country::find($value)?->name)
                            ->selectablePlaceholder(false)
                            ->preload()
                            ->live()
                            ->afterStateUpdated(function ($set) {
                                $set('world_division_id', null);
                                $set('world_city_id', null);
                            }),

                        Select::make('world_division_id')
                            ->label('State')
                            ->disabled(fn ($get) => $get('world_country_id') == null)
                            ->searchable()
                            ->options(fn ($get) => Division::where('country_id', $get('world_country_id'))->pluck('name', 'id')->toArray())
                            ->getSearchResultsUsing(fn (string $search, $get): array => Division::where('name', 'ilike', "%{$search}%")
                                ->where('country_id', $get('world_country_id'))
                                ->limit(50)->pluck('name', 'id')->toArray())
                            ->getOptionLabelUsing(fn ($value): ?string => Division::find($value)?->name)
                            ->live()
                            ->afterStateUpdated(function ($set) {
                                $set('world_city_id', null);
                            }),

                        Select::make('world_city_id')
                            ->label('City')
                            ->options(fn ($get) =>
                            $get('world_division_id') == null ? [] :
                                City::where('division_id', $get('world_division_id'))
                                ->pluck('name', 'id')->toArray())
                            ->native(false),

                        Textarea::make('note')
                            ->columnSpanFull()
                            ->placeholder('note'),
                    ]),




            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('no')
                    ->rowIndex(),

                TextColumn::make('name')
                    ->grow()
                    ->wrap()
                    ->sortable()
                    ->copyable()
                    ->searchable(),

                TextColumn::make('email')
                    ->placeholder('N/A')
                    ->sortable()
                    ->copyable()
                    ->searchable(),

                TextColumn::make('phone_no')
                    ->placeholder('N/A')
                    ->sortable()
                    ->copyable()
                    ->searchable(),

                TextColumn::make('note')
                    ->placeholder('N/A')
                    ->lineClamp(2),

            ])
            ->filters([])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'create' => CreateCustomer::route('/create'),
            'edit' => EditCustomer::route('/{record}/edit'),
        ];
    }
}
