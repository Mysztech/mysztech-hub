<?php

namespace App\Filament\Customer\Resources\ComboSets;

use App\Enums\ItemShapeEnum;
use App\Filament\Customer\Resources\ComboSets\Pages\CreateComboSet;
use App\Filament\Customer\Resources\ComboSets\Pages\EditComboSet;
use App\Filament\Customer\Resources\ComboSets\Pages\ListComboSets;
use App\Filament\Customer\Resources\Items\ItemResource;
use App\Models\Category;
use App\Models\Item;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Enums\IconSize;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use JaOcero\RadioDeck\Forms\Components\RadioDeck;

class ComboSetResource extends Resource
{
    private const ALL_CATEGORIES = '__all__';

    private const UNCATEGORIZED_CATEGORY = '__uncategorized__';

    protected static ?string $model = Item::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Items';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationLabel = 'Combo & Bundling';

    protected static ?string $modelLabel = 'Combo';

    protected static ?string $pluralModelLabel = 'Combo & Bundling';

    protected static ?int $navigationSort = 25;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('packaging_enabled', true)
            ->whereHas('outlets', fn (Builder $query) => $query->where('company_id', Auth::user()->staff->company_id));
    }

    public static function canViewAny(): bool
    {
        return ItemResource::canViewAny();
    }

    public static function canCreate(): bool
    {
        return ItemResource::canCreate();
    }

    public static function canEdit(Model $record): bool
    {
        return ItemResource::canEdit($record);
    }

    public static function canDelete(Model $record): bool
    {
        return ItemResource::canDelete($record);
    }

    public static function canDeleteAny(): bool
    {
        return ItemResource::canDeleteAny();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Combo details')
                ->description('Create the product sold as this combo.')
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')
                        ->label('Combo name')
                        ->required()
                        ->maxLength(255),

                    TextInput::make('price')
                        ->label('Combo price')
                        ->prefix('RM')
                        ->numeric(),
                ]),

            Section::make('Representation on POS')
                ->description('Choose a colour and shape, or use an image instead.')
                ->columnSpanFull()
                ->relationship('itemRepresentation')
                ->mutateRelationshipDataBeforeSaveUsing(function (array $data, $record): array {
                    if ($data['use_image'] == false && $record->itemRepresentation->image_path != null) {
                        Storage::disk('item')->delete($record->itemRepresentation->image_path);
                        $data['image_path'] = null;
                    }

                    return $data;
                })
                ->columns(2)
                ->schema([
                    Toggle::make('use_image')
                        ->label('Use image')
                        ->default(false)
                        ->columnSpanFull()
                        ->live(),

                    ColorPicker::make('color')
                        ->required()
                        ->default('#ccc')
                        ->hidden(fn ($get) => $get('use_image') == true),

                    RadioDeck::make('shape')
                        ->hidden(fn ($get) => $get('use_image') == true)
                        ->required()
                        ->options(ItemShapeEnum::toArray())
                        ->icons([
                            ItemShapeEnum::Square()->value => 'iconpark-square',
                            ItemShapeEnum::Circle()->value => 'ik-circle',
                            ItemShapeEnum::Hexagon()->value => 'iconpark-hexagonone-o',
                        ])
                        ->iconSize(IconSize::Large)
                        ->iconPosition(IconPosition::Before)
                        ->alignment(Alignment::Center)
                        ->extraCardsAttributes([
                            'class' => 'rounded-xl flex-wrap items-center gap-1',
                        ])
                        ->color('primary')
                        ->columns(3),

                    FileUpload::make('image_path')
                        ->label('Image')
                        ->image()
                        ->imageEditor()
                        ->imageResizeMode('cover')
                        ->imageCropAspectRatio('1')
                        ->imageResizeTargetWidth('500')
                        ->imageResizeTargetHeight('500')
                        ->disk('item')
                        ->directory(auth()->user()->staff->company_id.'/item-representation')
                        ->visibility('public')
                        ->storeFileNamesIn('image_name')
                        ->required()
                        ->hidden(fn ($get) => $get('use_image') == false),
                ]),

            Section::make('Outlets')
                ->description('Every selected item must be available in each outlet that sells this combo.')
                ->columnSpanFull()
                ->schema([
                    CheckboxList::make('outlet_options')
                        ->relationship('outlets', 'name')
                        ->required()
                        ->searchable()
                        ->bulkToggleable()
                        ->live()
                        ->afterStateUpdated(function (Get $get, Set $set): void {
                            foreach (array_keys($get('packaging_sets') ?? []) as $key) {
                                $set("packaging_sets.{$key}.category_id", self::ALL_CATEGORIES);
                            }
                        })
                        ->columns(1),
                ]),

            Section::make('Sets')
                ->description('Each set is a group of items the customer must choose from.')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('packaging_sets')
                        ->label('Sets')
                        ->defaultItems(1)
                        ->minItems(1)
                        ->addActionLabel('Add set')
                        ->schema([
                            Hidden::make('id'),

                            TextInput::make('name')
                                ->label('Set name')
                                ->placeholder('e.g. Pasta')
                                ->required()
                                ->maxLength(255),

                            TextInput::make('selection_count')
                                ->label('Quantity to choose')
                                ->integer()
                                ->minValue(1)
                                ->required(),

                            Select::make('category_id')
                                ->label('Filter items by category')
                                ->options(fn (Get $get): array => array_merge(
                                    [
                                        self::ALL_CATEGORIES => 'All categories',
                                        self::UNCATEGORIZED_CATEGORY => 'No category',
                                    ],
                                    self::availableCategories($get('../../outlet_options') ?? []),
                                ))
                                ->default(self::ALL_CATEGORIES)
                                ->searchable()
                                ->preload()
                                ->live()
                                ->dehydrated(false),

                            Hidden::make('choice_ids'),

                            CheckboxList::make('selected_item_ids')
                                ->label('Items in this set')
                                ->helperText('Choose outlets first. Previously selected items remain visible if unavailable and must be removed before saving. Customers may choose the same item more than once.')
                                ->options(fn (Get $get): array => self::availableItems(
                                    $get('category_id'),
                                    $get('selected_item_ids') ?? [],
                                    $get('../../outlet_options') ?? [],
                                ))
                                ->required()
                                ->searchable()
                                ->bulkToggleable()
                                ->columns(1)
                                ->extraAttributes(['class' => 'combo-item-options']),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Combo name')
                    ->searchable(),
                TextColumn::make('price')
                    ->label('Price')
                    ->money('MYR'),
                TextColumn::make('packaging_sets_count')
                    ->label('Sets')
                    ->counts('packagingSets'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function availableItems(?string $categoryId = null, array $selectedItemIds = [], array $outletIds = []): array
    {
        $selectedItemIds = collect($selectedItemIds)
            ->filter()
            ->map(fn ($id): string => (string) $id)
            ->all();

        $items = self::availableItemsQuery($categoryId, $outletIds)->orderBy('name')->pluck('name', 'id');

        if ($selectedItemIds === []) {
            return $items->all();
        }

        return self::availableItemsQuery()
            ->whereKey($selectedItemIds)
            ->pluck('name', 'id')
            ->union($items)
            ->all();
    }

    public static function availableCategories(array $outletIds): array
    {
        return Category::query()
            ->whereIn('id', self::availableItemsQuery(null, $outletIds)->select('category_id'))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    private static function availableItemsQuery(?string $categoryId = null, ?array $outletIds = null): Builder
    {
        $query = Item::query()
            ->where('packaging_enabled', false)
            ->whereHas('outlets', fn (Builder $query) => $query->where('company_id', Auth::user()->staff->company_id))
            ->when($categoryId === self::UNCATEGORIZED_CATEGORY, fn (Builder $query) => $query->whereNull('category_id'))
            ->when(filled($categoryId) && ! in_array($categoryId, [self::ALL_CATEGORIES, self::UNCATEGORIZED_CATEGORY], true), fn (Builder $query) => $query->where('category_id', $categoryId));

        if ($outletIds === []) {
            $query->whereKey([]);
        }

        foreach ($outletIds ?? [] as $outletId) {
            $query->whereHas('outlets', fn (Builder $query) => $query->where('outlets.id', $outletId));
        }

        return $query;
    }

    public static function packagingSetsFromForm(array $sets): array
    {
        return collect($sets)->map(fn (array $set): array => [
            'id' => $set['id'] ?? null,
            'name' => $set['name'] ?? null,
            'selection_count' => $set['selection_count'] ?? null,
            'choices' => collect($set['selected_item_ids'] ?? [])
                ->filter()
                ->map(fn ($itemId): array => [
                    'id' => $set['choice_ids'][$itemId] ?? null,
                    'unit_item_id' => $itemId,
                ])
                ->values()
                ->all(),
        ])->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListComboSets::route('/'),
            'create' => CreateComboSet::route('/create'),
            'edit' => EditComboSet::route('/{record}/edit'),
        ];
    }
}
