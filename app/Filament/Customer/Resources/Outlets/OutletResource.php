<?php

namespace App\Filament\Customer\Resources\Outlets;

use App\Filament\Customer\Resources\Outlets\Pages\CreateOutlet;
use App\Filament\Customer\Resources\Outlets\Pages\EditOutlet;
use App\Filament\Customer\Resources\Outlets\Pages\ListOutlets;
use App\Models\Outlet;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Khsing\World\Models\City;
use Khsing\World\Models\Country;
use Khsing\World\Models\Division;

class OutletResource extends Resource
{
    protected static ?string $model = Outlet::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Outlet';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?int $navigationSort = -2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')->label('Name')
                            ->placeholder('Ex: Outlet 1')
                            ->required(),
                        TextInput::make('phone_no')->label('Phone No')
                            ->tel()
                            ->placeholder('Ex: 0123456789')
                            ->required(),
                        Textarea::make('address')->label('Address')
                            ->placeholder('Full address')
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('postcode')
                            ->placeholder('12345')
                            ->numeric()
                            ->required(),
                        Select::make('world_country_id')
                            ->label('Country')
                            ->default(87) // MY
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => Country::where('name', 'ilike', "%{$search}%")->limit(50)->pluck('name', 'id')->toArray())
                            ->getOptionLabelUsing(fn ($value): ?string => Country::find($value)?->name)
                            ->selectablePlaceholder(false)
                            ->preload()
                            ->live()
                            ->required()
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
                            ->required()
                            ->afterStateUpdated(function ($set) {
                                $set('world_city_id', null);
                            }),

                        Select::make('world_city_id')
                            ->label('City')
                            ->options(fn ($get) => $get('world_division_id') == null ? [] :
                                City::where('division_id', $get('world_division_id'))
                                    ->pluck('name', 'id')->toArray())
                            ->native(false)
                            ->required(),

                        Textarea::make('description')->label('Description')
                            ->placeholder('Description')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('no')
                    ->rowIndex(),
                TextColumn::make('next_order_number')
                    ->label('Next Order #'),
                TextColumn::make('name')->searchable()
                    ->wrap()
                    ->sortable(),
                TextColumn::make('phone_no')->searchable(),
                TextColumn::make('full_address')->wrap(),

            ])
            ->filters([
                SelectFilter::make('world_city_id')
                    ->label('City')
                    ->relationship('city', 'name')
                    ->searchable(),
                SelectFilter::make('world_division_id')
                    ->label('State')
                    ->relationship('division', 'name')
                    ->searchable(),
                SelectFilter::make('world_country_id')
                    ->label('Country')
                    ->relationship('country', 'name')
                    ->searchable(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOutlets::route('/'),
            'create' => CreateOutlet::route('/create'),
            'edit' => EditOutlet::route('/{record}/edit'),
        ];
    }
}
