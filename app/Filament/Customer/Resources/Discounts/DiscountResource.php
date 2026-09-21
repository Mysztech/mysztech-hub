<?php

namespace App\Filament\Customer\Resources\Discounts;

use App\Enums\DiscountOptionEnum;
use App\Enums\DiscountTypeEnum;
use App\Filament\Customer\Resources\Discounts\Pages\CreateDiscount;
use App\Filament\Customer\Resources\Discounts\Pages\EditDiscount;
use App\Filament\Customer\Resources\Discounts\Pages\ListDiscounts;
use App\Models\Category;
use App\Models\Discount;
use App\Models\Item;
use App\Models\Outlet;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class DiscountResource extends Resource
{
    protected static ?string $model = Discount::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Items';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    public static $container = null;

    protected static ?int $navigationSort = 50;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(6)
                    ->columnSpanFull()
                    ->schema([
                        Section::make()
                            ->columnSpan(4)
                            ->columns(2)
                            ->schema([

                                TextInput::make('name')
                                    ->required()
                                    ->placeholder('Ex: Anniv. Sale')
                                    ->label('Name'),

                                Select::make('option')
                                    ->native(false)
                                    ->options(DiscountOptionEnum::toArray())
                                    ->required()
                                    ->live()
                                    ->label('Apply')
                                    ->afterStateUpdated(function ($set, $get, $component) {
                                        $set('item_options', null);
                                        $set('category_options', null);

                                        // Reset type to Percentage if ToWholeOrder is selected and current type is Amount
                                        if (
                                            $get('option') == DiscountOptionEnum::ToWholeOrder()->value &&
                                            $get('type') == DiscountTypeEnum::Amount()->value
                                        ) {
                                            $set('type', DiscountTypeEnum::Percentage()->value);
                                        }

                                        static::$container = $component;
                                        static::fillCheckboxList($component, 'categorySection');
                                        static::fillCheckboxList($component, 'itemSection');
                                    }),

                                Radio::make('type')
                                    ->live()
                                    ->options(function ($get) {
                                        // Only show Percentage option for whole order discounts
                                        if ($get('option') == DiscountOptionEnum::ToWholeOrder()->value) {
                                            return [DiscountTypeEnum::Percentage()->value => 'Percentage'];
                                        }

                                        return DiscountTypeEnum::toArray();
                                    })
                                    ->gridDirection(gridDirection: 'row')
                                    ->required(),

                                TextInput::make('value')
                                    ->placeholder('0')
                                    ->required()
                                    ->disabled(fn ($get) => $get('type') == null)
                                    ->suffix(fn ($get) => $get('type') == DiscountTypeEnum::Percentage()->value ? '%' : false)
                                    ->prefix(fn ($get) => $get('type') == DiscountTypeEnum::Amount()->value ? 'RM' : false)
                                    ->mask(fn ($get) => $get('type') == DiscountTypeEnum::Amount()->value ? RawJs::make('$money($input)') : false)
                                    ->stripCharacters(fn ($get) => $get('type') == DiscountTypeEnum::Amount()->value ? ',' : false)
                                    ->numeric(),

                                DateTimePicker::make('valid_from')
                                    ->seconds(false)
                                    // ->native(false)
                                    ->required()
                                    // ->minDate(now())
                                    ->prefixIcon('heroicon-o-calendar')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn ($set) => $set('valid_to', null))
                                    ->placeholder('Pick date')
                                    ->displayFormat('d/m/Y H:i'),

                                DateTimePicker::make('valid_to')
                                    ->placeholder('Pick date')
                                    ->seconds(false)
                                    // ->native(false)
                                    ->required()
                                    ->minDate(fn ($get) => $get('valid_from'))
                                    ->prefixIcon('heroicon-o-calendar')
                                    ->displayFormat('d/m/Y H:i'),
                            ]),

                        Grid::make(1)
                            ->columnSpan(2)
                            ->schema([
                                Section::make('Outlets')
                                    ->icon('fas-store')
                                    ->collapsible()
                                    // ->columnSpan(fn($get) => $get('option') == DiscountOptionEnum::ToSelectedCategories()->value ? 1 : 2)
                                    ->schema([

                                        Placeholder::make('outlet_status')
                                            ->hiddenLabel()
                                            ->hidden(Outlet::count() > 0)
                                            ->content(new HtmlString('
                                <div class="flex flex-col justify-center items-center">
                                    <h1 class="text-md font-bold text-gray-500">No outlet yet</h1>
                                    <p class="text-gray-300">To create an outlet, go to Outlet > Outlets<p/>
                                </div>
                            ')),

                                        CheckboxList::make('outlet_options')
                                            ->relationship('outlets', 'name')
                                            ->gridDirection('row')
                                            ->columns(2)
                                            ->columnSpanFull()
                                            ->live()
                                            ->hiddenLabel()
                                            ->searchable()
                                            ->bulkToggleable()
                                            ->required()
                                            ->selectAllAction(
                                                fn ($action) => $action->label('Select all outlets'),
                                            )->afterStateUpdated(function ($set, $component) {
                                                $set('item_options', null);

                                                $components = $component->getContainer()
                                                    ->getParentComponent()
                                                    ->getContainer()
                                                    ->getParentComponent()
                                                    ->getContainer()
                                                    ->getParentComponent()
                                                    ->getContainer()
                                                    ->getComponents();

                                                foreach ($components as $c) {
                                                    if ($c->getKey() == 'itemSection') {
                                                        $c->getChildComponentContainer() // Checkbox List
                                                            ->fill();
                                                        break;
                                                    }
                                                }
                                            }),
                                    ]),

                            ]),
                    ]),

                Section::make('Categories')
                    ->icon('fas-tags')
                    ->visible(fn ($get) => $get('option') == DiscountOptionEnum::ToSelectedCategories()->value)
                    ->collapsible()
                    ->columnSpanFull()
                    ->schema([
                        Placeholder::make('category_status')
                            ->columnSpanFull()
                            ->hiddenLabel()
                            ->hidden(Category::count() > 0)
                            ->content(new HtmlString('
                                <div class="flex flex-col justify-center items-center">
                                    <h1 class="text-md font-bold text-gray-500">No category yet</h1>
                                    <p class="text-gray-300">To create a category, go to Items > Categories<p/>
                                </div>
                            ')),

                        CheckboxList::make('category_options')
                            ->relationship('categories', 'name')
                            ->columnSpanFull()
                            ->gridDirection('row')
                            ->columns(4)
                            ->hiddenLabel()
                            ->bulkToggleable()
                            ->searchable()
                            ->selectAllAction(
                                fn ($action) => $action->label('Select all categories'),
                            ),
                    ])->key('categorySection'),

                Section::make('Items')
                    ->icon('fas-boxes')
                    ->visible(fn ($get) => $get('option') == DiscountOptionEnum::ToSelectedItems()->value)
                    ->collapsible()
                    ->columnSpanFull()
                    ->schema([

                        Placeholder::make('item_status')
                            ->hiddenLabel()
                            ->columnSpanFull()
                            ->hidden(Item::count() > 0)
                            ->content(new HtmlString('
                                <div class="flex flex-col justify-center items-center">
                                    <h1 class="text-md font-bold text-gray-500">No item yet</h1>
                                    <p class="text-gray-300">To create an item, go to Items > Items<p/>
                                </div>
                            ')),

                        CheckboxList::make('item_options')
                            ->relationship(
                                'items',
                                'name',
                                // Filament runs `select distinct items.*` for BelongsToMany options, and
                                // PostgreSQL cannot DISTINCT the json column (variant_option_json).
                                modifyQueryUsing: fn (Builder $query, $get) => $query
                                    ->select(['items.id', 'items.name'])
                                    ->whereHas(
                                        'outlets',
                                        function ($query) use ($get) {
                                            $query->whereIn('outlets.id', $get('outlet_options'));
                                        },
                                    )
                            )
                            ->gridDirection('row')
                            ->columnSpanFull()
                            ->columns(4)
                            ->hiddenLabel()
                            ->searchable(),
                    ])->key('itemSection'),

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('no')
                    ->rowIndex(),

                TextColumn::make('name')
                    ->wrap()
                    ->searchable(),

                TextColumn::make('value')
                    ->alignCenter()
                    ->formatStateUsing(function ($state, $record) {
                        return $record->type == DiscountTypeEnum::Amount() ? 'RM '.number_format($state, 2) : (int) $state.'%';
                    }),

                TextColumn::make('valid_from')
                    ->dateTime('d/m/Y h:i'),

                TextColumn::make('valid_to')
                    ->dateTime('d/m/Y h:i'),

                TextColumn::make('option')
                    ->formatStateUsing(fn ($state) => DiscountOptionEnum::from($state)->label),

                TextColumn::make('outlets.name')
                    ->wrap()
                    ->searchable(),

            ])
            ->filters([
                SelectFilter::make('type')
                    ->options(DiscountTypeEnum::toArray())
                    ->native(false),

                SelectFilter::make('option')
                    ->options(DiscountOptionEnum::toArray())
                    ->native(false),

                SelectFilter::make('Outlet')
                    ->relationship('outlets', 'name')
                    ->native(false),

                SelectFilter::make('Category')
                    ->relationship('categories', 'name')
                    ->native(false),

            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDiscounts::route('/'),
            'create' => CreateDiscount::route('/create'),
            'edit' => EditDiscount::route('/{record}/edit'),
        ];
    }

    protected static function fillCheckboxList($component, $key)
    {
        $components = $component
            ->getContainer()
            ->getParentComponent() // section component
            ->getContainer()
            ->getParentComponent() // grid
            ->getContainer()
            ->getComponents(); // form

        foreach ($components as $c) {
            if ($c->getKey() == $key) {
                $c->getChildComponentContainer() // Checkbox List
                    ->fill();
                break;
            }
        }
    }
}
