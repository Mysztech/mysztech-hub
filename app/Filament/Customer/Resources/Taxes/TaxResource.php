<?php

namespace App\Filament\Customer\Resources\Taxes;

use App\Enums\TaxOptionEnum;
use App\Enums\TaxTypeEnum;
use App\Filament\Customer\Resources\Taxes\Pages\CreateTax;
use App\Filament\Customer\Resources\Taxes\Pages\EditTax;
use App\Filament\Customer\Resources\Taxes\Pages\ListTaxes;
use App\Models\Category;
use App\Models\Item;
use App\Models\OrderOption;
use App\Models\Outlet;
use App\Models\Tax;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class TaxResource extends Resource
{
    protected static ?string $model = Tax::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-percent-badge';

    protected static ?int $navigationSort = 60;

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
                                    ->placeholder('Ex: SST')
                                    ->maxLength(20)
                                    ->label('Name'),

                                TextInput::make('rate')
                                    ->required()
                                    ->placeholder('6')
                                    ->numeric()
                                    ->label('Tax Rate (%)'),
                                Select::make('type')
                                    ->native(false)
                                    ->required()
                                    ->options(TaxTypeEnum::toArray())
                                    ->label('Type'),
                                Select::make('option')
                                    ->native(false)
                                    ->required()
                                    ->options(TaxOptionEnum::toArray())
                                    ->live()
                                    ->label('Apply')
                                    ->afterStateUpdated(function ($set, $component) {
                                        $set('item_options', null);
                                        $set('category_options', null);

                                        static::fillCheckboxList($component, 'categorySection');
                                        static::fillCheckboxList($component, 'itemSection');
                                    }),

                                Radio::make('is_order_option_checked')
                                    ->label('Tax application depends on order option')
                                    ->live()
                                    ->boolean()
                                    ->required()
                                    ->afterStateUpdated(function ($component) {
                                        // Important: applying this logic in both outlet_option component and here to fill the list with correct values
                                        static::fillCheckboxList($component, 'orderOptionSection');
                                    }),

                            ]),

                        Section::make('Outlets')
                            ->icon('fas-store')
                            ->columnSpanFull()
                            ->collapsible()
                            // ->columnSpan(fn($get) =>
                            // $get('option') == TaxOptionEnum::DontApply() ||
                            //     $get('option') == TaxOptionEnum::ToAllItems() ||
                            //     $get('option') == TaxOptionEnum::ToNewItems() ||
                            //     $get('option') == TaxOptionEnum::ToExistingItems() ||
                            //     $get('option') == TaxOptionEnum::ToSelectedItems() ||
                            //     $get('option') == TaxOptionEnum::DontApply() ||
                            //     $get('option') == null   ? 2 : 1)
                            ->columnSpan(2)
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
                                    ->searchable()
                                    ->columnSpanFull()
                                    ->live()
                                    ->required()
                                    ->hiddenLabel()
                                    ->bulkToggleable()
                                    ->selectAllAction(
                                        fn ($action) => $action->label('Select all outlets'),
                                    )->afterStateUpdated(function ($set, $component) {
                                        $set('item_options', null);
                                        $set('order_options', null);

                                        static::fillCheckboxList($component, 'orderOptionSection');
                                        static::fillCheckboxList($component, 'itemSection');
                                    }),
                            ]),

                        Section::make('Categories')
                            ->columnSpanFull()
                            ->visible(fn ($get) => $get('option') == TaxOptionEnum::ToSelectedCategories()->value)
                            ->columnSpanFull()
                            ->icon('fas-folder-tree')
                            ->collapsible()
                            ->schema([

                                Placeholder::make('category_status')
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
                                    ->gridDirection('row')
                                    ->columns(4)
                                    ->searchable()
                                    ->columnSpanFull()
                                    ->hiddenLabel()
                                    ->bulkToggleable()
                                    ->selectAllAction(
                                        fn ($action) => $action->label('Select all categories'),
                                    ),
                            ])->key('categorySection'),

                        Section::make('Items')
                            ->columnSpanFull()
                            ->visible(fn ($get) => $get('option') == TaxOptionEnum::ToSelectedItems()->value)
                            ->icon('fas-box')
                            ->collapsible()
                            ->schema([

                                Placeholder::make('item_status')
                                    ->hiddenLabel()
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
                                                    $query->whereIn('id', $get('outlet_options'));
                                                },
                                            )
                                    )
                                    ->gridDirection('row')
                                    ->columns(4)
                                    ->columnSpanFull()
                                    ->hiddenLabel()
                                    ->searchable(),
                            ])->key('itemSection'),

                        Section::make('Order Options')
                            ->columnSpanFull()
                            ->visible(fn ($get) => $get('is_order_option_checked'))
                            ->icon('fas-list-check')
                            ->collapsible()
                            ->schema([

                                Placeholder::make('order_option_status')
                                    ->hiddenLabel()
                                    ->hidden(fn ($get) => OrderOption::whereIn('outlet_id', $get('outlet_options'))->count() > 0)
                                    ->content(new HtmlString('
                                        <div class="flex flex-col justify-center items-center">
                                            <h1 class="text-md font-bold text-gray-500">No order option</h1>
                                        </div>
                                    ')),

                                CheckboxList::make('order_options')
                                    ->relationship(
                                        'orderOptions',
                                        'name',
                                        modifyQueryUsing: fn (Builder $query, $get) => $query->whereIn('outlet_id', $get('outlet_options'))
                                    )
                                    ->descriptions(function ($component) {
                                        $optionIds = array_keys($component->getOptions());
                                        $optionsOutlet = OrderOption::whereIn('id', $optionIds)
                                            ->with('outlet:id,name')
                                            ->get()
                                            ->pluck('outlet.name', 'id'); // pluck the collection

                                        return $optionsOutlet;
                                    })
                                    ->gridDirection('row')
                                    ->columns(4)
                                    ->searchable()
                                    ->columnSpanFull()
                                    ->hiddenLabel()
                                    ->bulkToggleable()
                                    ->selectAllAction(
                                        fn ($action) => $action->label('Select all order options'),
                                    ),
                            ])->key('orderOptionSection'),

                    ]),

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('no')
                    ->rowindex(),
                TextColumn::make('name')->grow()
                    ->wrap()->searchable(),
                TextColumn::make('rate')
                    ->label('Rate')
                    ->suffix('%')
                    ->searchable(),
                TextColumn::make('type')->formatStateUsing(fn ($state) => TaxTypeEnum::from($state)->label),
                TextColumn::make('option')->formatStateUsing(fn ($state) => TaxOptionEnum::from($state)->label),
            ])
            ->filters([

                SelectFilter::make('type')
                    ->options(TaxTypeEnum::toArray())
                    ->native(false),

                SelectFilter::make('option')
                    ->options(TaxOptionEnum::toArray())
                    ->native(false),

                SelectFilter::make('Outlet')
                    ->relationship('outlets', 'name')
                    ->native(false),

                SelectFilter::make('Category')
                    ->relationship('categories', 'name')
                    ->native(false),

                SelectFilter::make('Order Option')
                    ->relationship('orderOptions', 'name')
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
            'index' => ListTaxes::route('/'),
            'create' => CreateTax::route('/create'),
            'edit' => EditTax::route('/{record}/edit'),
        ];
    }

    protected static function fillCheckboxList($component, $key)
    {
        $section = $component
            ->getContainer()
            ->getParentComponent() // section component
            ->getContainer() // parent of this section is a form
            ->getComponent($key); // target section

        if ($section) {
            // if visible
            $section
                ->getChildComponentContainer() // Checkbox List
                ->fill(); // need to fill dynamically enabled Checkbox List to make it properly selectable
        }
    }
}
