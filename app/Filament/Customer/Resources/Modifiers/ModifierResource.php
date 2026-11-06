<?php

namespace App\Filament\Customer\Resources\Modifiers;

use App\Filament\Customer\Resources\Modifiers\Pages\CreateModifier;
use App\Filament\Customer\Resources\Modifiers\Pages\EditModifier;
use App\Filament\Customer\Resources\Modifiers\Pages\ListModifiers;
use App\Models\Item;
use App\Models\Modifier;
use App\Models\Outlet;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class ModifierResource extends Resource
{
    protected static ?string $model = Modifier::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Items';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'Modifiers & Combo Groups';

    protected static ?int $navigationSort = 40;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Section::make('Modifier or combo group')
                            ->description('Create a combo group such as "Choose a drink", then link each option to a saved catalog item below.')
                            ->columnSpanFull()
                            ->columns(2)
                            ->schema([
                                TextInput::make('name')
                                    ->required()
                                    ->placeholder('Ex: Add Ons or Choose a drink')
                                    ->label('Group name'),

                                Select::make('categories')
                                    ->relationship('categories', 'name')
                                    ->preload()
                                    ->multiple()
                                    ->reactive()
                                    ->afterStateUpdated(
                                        fn (Set $set, $state) => $set('apply_to_category_items', false)
                                    ),

                                Checkbox::make('apply_to_category_items')
                                    ->columnSpanFull()
                                    ->label('Apply to all items under the selected categories')
                                    ->helperText('When checked, this modifier will be automatically enabled for all items in the selected categories')
                                    ->default(false)
                                    ->disabled(fn (Get $get) => empty($get('categories')))
                                    ->reactive()
                                    ->dehydrated(false),

                                Repeater::make('modifierOptions')
                                    ->relationship('modifierOptions')
                                    ->table([
                                        TableColumn::make('Catalog item'),
                                        TableColumn::make('name')->markAsRequired(),
                                        TableColumn::make('price')->markAsRequired(),
                                        TableColumn::make('cost'),
                                    ])
                                    ->compact()
                                    ->schema([
                                        Select::make('item_id')
                                            ->label('Catalog item')
                                            ->options(fn () => Item::query()->orderBy('name')->pluck('name', 'id'))
                                            ->searchable()
                                            ->preload()
                                            ->live()
                                            ->helperText('For a combo, select the saved item here. Leave empty for a normal add-on.')
                                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                                if (! $state) {
                                                    return;
                                                }

                                                $item = Item::find($state);
                                                if ($item) {
                                                    $set('name', $item->name);
                                                }
                                            }),

                                        TextInput::make('name')
                                            ->columnSpan(2)
                                            ->required()
                                            ->placeholder('Ex: Delivery Charge')
                                            ->label('Option name'),

                                        TextInput::make('price')
                                            ->columnSpan(1)
                                            ->required()
                                            ->placeholder('0.00')
                                            ->mask(RawJs::make('$money($input)'))
                                            ->stripCharacters(',')
                                            ->numeric()
                                            ->prefix('RM'),

                                        TextInput::make('cost')
                                            ->columnSpan(1)
                                            ->nullable()
                                            ->placeholder('0.00')
                                            ->mask(RawJs::make('$money($input)'))
                                            ->stripCharacters(',')
                                            ->numeric()
                                            ->prefix('RM'),
                                    ])
                                    ->reorderable()
                                    ->minItems(1)
                                    ->columnSpan('full')
                                    ->addAction(
                                        fn ($action) => $action
                                            ->icon('heroicon-o-plus')
                                            ->label('Add modifier option'),
                                    )
                                    ->orderColumn('order_column'),

                            ]),

                        Section::make('Outlets')
                            ->icon('fas-store')
                            ->columnSpanFull()
                            ->collapsible()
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
                                    ->searchable()
                                    ->columnSpanFull()
                                    ->columns(4)
                                    ->hiddenLabel()
                                    ->bulkToggleable()
                                    ->required()
                                    ->selectAllAction(
                                        fn ($action) => $action->label('Select all outlets'),
                                    ),
                            ]),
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
                    ->searchable(),

                TextColumn::make('optionCount')
                    ->label('Total Modifier Options'),
            ])
            ->filters([
                SelectFilter::make('Outlet')
                    ->relationship('outlets', 'name')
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
            'index' => ListModifiers::route('/list'),
            'create' => CreateModifier::route('/create'),
            'edit' => EditModifier::route('/{record}/edit'),
        ];
    }
}
