<?php

namespace App\Filament\Customer\Resources\Items;

use App\Enums\ItemShapeEnum;
use App\Enums\ItemSoldByEnum;
use App\Filament\Customer\Resources\Items\Pages\CreateItem;
use App\Filament\Customer\Resources\Items\Pages\EditItem;
use App\Filament\Customer\Resources\Items\Pages\ListItems;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\Modifier;
use App\Models\Outlet;
use App\Models\Variant;
use App\Models\VariantOption;
use App\Rules\UniqueBarcodeInCompany;
use App\Services\ItemPackagingService;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Enums\IconSize;
use Filament\Support\RawJs;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use JaOcero\RadioDeck\Forms\Components\RadioDeck;
use Symfony\Component\Uid\Ulid;

use function Filament\Support\original_request;

class ItemResource extends Resource
{
    protected static ?string $model = Item::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Items';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?int $navigationSort = 20;

    public static function getNavigationItems(): array
    {
        return [
            ...parent::getNavigationItems(),
            NavigationItem::make('Combo Sets')
                ->key(static::class.'-combo-sets')
                ->group(static::getNavigationGroup())
                ->icon('heroicon-o-rectangle-stack')
                ->sort((static::getNavigationSort() ?? 0) + 1)
                ->url(static::getUrl('index', [
                    'tableFilters' => ['packaging_enabled' => ['value' => 1]],
                ]))
                ->isActiveWhen(fn (): bool => original_request()->routeIs(static::getRouteBaseName().'.index')
                    && original_request()->input('tableFilters.packaging_enabled.value') === '1'),
        ];
    }

    public static function form(Schema $schema): Schema
    {

        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')->label('Name')
                            ->placeholder('Name')
                            ->required(),

                        Select::make('category_id')
                            ->label('Category')
                            ->options(Category::all()->pluck('name', 'id'))
                            ->searchable()
                            ->afterStateUpdated(function (?string $state, $set, $get) {
                                if (Modifier::count() == 0) {
                                    // if no modifier created, leave
                                    return;
                                }

                                // auto set associate modifiers
                                $existingConfig = $get('modifiers_config') ?? [];
                                $existingModifierIds = array_column($existingConfig, 'modifier_id');

                                $category = Category::find($state);
                                if ($category) {
                                    $catModIds = $category->modifiers()->pluck('modifiers.id')->toArray();

                                    // Add category modifiers that aren't already in the config
                                    foreach ($catModIds as $modId) {
                                        if (! in_array($modId, $existingModifierIds)) {
                                            $existingConfig[] = [
                                                'modifier_id' => $modId,
                                                'required_num' => null,
                                            ];
                                        }
                                    }

                                    $set('modifiers_config', $existingConfig);
                                }
                            })
                            ->live()
                            ->native(false),

                        TextInput::make('description')
                            ->label('Description')->placeholder('Description')
                            ->columnSpanFull(),

                        Radio::make('sold_by')
                            ->options(ItemSoldByEnum::toArray())
                            ->gridDirection(gridDirection: 'row')
                            ->live()
                            ->required(),

                        TextInput::make('unit')
                            ->label('Unit')
                            ->placeholder('e.g., kg, g, ml, l')
                            ->maxLength(50)
                            ->required(fn (Get $get): bool => $get('sold_by') === ItemSoldByEnum::Measurement()->value)
                            ->hidden(function (Get $get) {
                                if (boolval($get('variants_enabled'))) {
                                    return true;
                                }

                                return $get('sold_by') !== ItemSoldByEnum::Measurement()->value;
                            }),

                        Toggle::make('outlet_pricing_enabled')
                            ->label('Enable outlet-specific pricing')
                            ->helperText('Copies the current price to each selected outlet. Leave an outlet price blank for open price. Turn this off to edit the base price again.')
                            ->live()
                            ->afterStateUpdated(function (mixed $state, Get $get, Set $set): void {
                                if (! $state) {
                                    return;
                                }

                                $set('outlet_price_values', self::fillMissingOutletPriceValues(
                                    [],
                                    $get('outlet_options') ?? [],
                                    (bool) $get('variants_enabled'),
                                    $get('variant_option_json') ?? [],
                                    $get('price'),
                                ));
                            })
                            ->columnSpanFull(),

                        TextInput::make('price')->numeric()->label('Price')
                            ->prefix('RM')
                            ->mask(RawJs::make('$money($input)'))
                            ->stripCharacters(',')
                            ->numeric()
                            ->placeholder('Price')
                            ->helperText(fn (Get $get): string => (bool) $get('packaging_enabled')
                                ? 'This is the combo price. Chosen item prices are not added to it.'
                                : 'Leave the field blank to indicate the price upon sale')
                            ->visible(fn (Get $get): bool => ! (bool) $get('variants_enabled') && ! (bool) $get('outlet_pricing_enabled')),

                        TextInput::make('cost')->numeric()->label('Cost')
                            ->prefix('RM')
                            ->placeholder('Cost')
                            ->mask(RawJs::make('$money($input)'))
                            ->stripCharacters(',')
                            ->numeric()
                            ->nullable()
                            ->hidden(function (Get $get) {
                                return boolval($get('variants_enabled'));
                            }),
                        TextInput::make('sku')->label('Sku')
                            ->placeholder('10141')
                            ->maxLength(64)
                            ->hidden(function (Get $get) {
                                return boolval($get('variants_enabled'));
                            }),
                        TextInput::make('barcode')->label('Barcode')
                            ->rules(function ($component, $get) {
                                return [
                                    new UniqueBarcodeInCompany(
                                        Auth::user()->staff->company_id,
                                        $component->getRecord()?->id,
                                        'items',
                                    ),
                                    function ($attribute, $value, $fail, $component) use ($get) {
                                        // Only validate if value is not empty
                                        if (! $value) {
                                            return;
                                        }

                                        $repeaterItems = $get('variant_option_json') ?? [];

                                        foreach ($repeaterItems as $item) {
                                            if (isset($item['barcode']) && $item['barcode'] && $value === $item['barcode']) {
                                                $fail('Item barcode cannot be the same as any variant barcode.');
                                                break;
                                            }
                                        }
                                    },
                                ];
                            })
                            ->placeholder('Barcode'),

                        Toggle::make('tracking_enabled')
                            ->label('Enable Inventory Tracking')
                            ->helperText('When enabled, inventory entries for this item will have tracking enabled')
                            ->live()
                            ->columnSpanFull(),

                        TextInput::make('low_stock_threshold')
                            ->label('Low Stock Threshold')
                            ->helperText('Applied to every outlet this item is stocked in')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->placeholder('0')
                            ->visible(fn (Get $get): bool => (bool) $get('tracking_enabled'))
                            ->columnSpanFull(),
                    ]),

                Section::make('Unit & Packaging')
                    ->description('Build a combo from required sets of registered item choices.')
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('packaging_enabled')
                            ->label('Enable combo sets')
                            ->helperText('The item keeps its own selling price. Turning this off keeps the saved set setup.')
                            ->default(false)
                            ->live(),

                        Repeater::make('packaging_sets')
                            ->label('Combo sets')
                            ->defaultItems(0)
                            ->reorderable()
                            ->addActionLabel('Add set')
                            ->addActionAlignment(Alignment::End)
                            ->required(fn (Get $get): bool => (bool) $get('packaging_enabled'))
                            ->minItems(1)
                            ->visible(fn (Get $get): bool => (bool) $get('packaging_enabled'))
                            ->schema([
                                Hidden::make('id'),

                                TextInput::make('name')
                                    ->label('Set name')
                                    ->required()
                                    ->placeholder('e.g. Pasta'),

                                TextInput::make('selection_count')
                                    ->label('Need to choose')
                                    ->integer()
                                    ->required()
                                    ->minValue(1),

                                Repeater::make('choices')
                                    ->label('Registered item choices')
                                    ->defaultItems(0)
                                    ->reorderable(false)
                                    ->addActionLabel('Add registered item')
                                    ->minItems(1)
                                    ->table([
                                        TableColumn::make('Registered item')->markAsRequired(),
                                    ])
                                    ->schema([
                                        Hidden::make('id'),

                                        Select::make('unit_item_id')
                                            ->label('Registered item')
                                            ->options(fn (?Item $record): array => Item::query()
                                                ->where('variants_enabled', false)
                                                ->where('packaging_enabled', false)
                                                ->whereHas('outlets', fn ($query) => $query->where('company_id', Auth::user()->staff->company_id))
                                                ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
                                                ->orderBy('name')
                                                ->pluck('name', 'id')
                                                ->all())
                                            ->required()
                                            ->distinct()
                                            ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                            ->searchable()
                                            ->preload(),
                                    ]),
                            ])
                            ->afterStateHydrated(function ($component, $state, ?Item $record): void {
                                if ($record && blank($state)) {
                                    $component->state($record->packagingSets()->with('choices')->get()->map(fn ($set): array => [
                                        'id' => $set->id,
                                        'name' => $set->name,
                                        'selection_count' => $set->selection_count,
                                        'choices' => $set->choices->map(fn ($choice): array => [
                                            'id' => $choice->id,
                                            'unit_item_id' => $choice->unit_item_id,
                                        ])->all(),
                                    ])->all());
                                }
                            }),
                    ]),

                // variants
                Section::make('Variants')
                    ->collapsible()
                    ->columnSpanFull()
                    ->schema([

                        //     Placeholder::make('variant_status')
                        //         ->hiddenLabel()
                        //         ->hidden(Variant::count() > 0)
                        //         ->content(new HtmlString('
                        //     <div class="flex flex-col justify-center items-center">
                        //         <h1 class="text-md font-bold text-gray-500">No variant yet</h1>
                        //         <p class="text-gray-300">To create a variant, go to Items > Variants<p/>
                        //     </div>
                        // ')),

                        Toggle::make('variants_enabled')
                            ->label('Enable variant')
                            ->default(false)
                            ->live()
                            ->afterStateUpdated(function (Set $set, Get $get, ?bool $state) {
                                if ($state) {
                                    // When variants are enabled, clear item-level fields
                                    // These values should only exist in variant_option_json
                                    $set('price', null);
                                    $set('cost', null);
                                    $set('sku', null);
                                    $set('inventory_id', null);
                                }

                                // When disabled, enableTracking() will handle inventory transition automatically on save
                            }),

                        Select::make('variant_id')
                            ->dehydrated(false)
                            ->label('Predefined Variant')
                            ->live()
                            ->hidden(function (Get $get) {
                                $enableOptions = boolval($get('variants_enabled'));

                                if ($enableOptions) {
                                    return false;
                                }

                                return true;
                            })
                            ->afterStateUpdated(function (Set $set, Get $get, ?string $state) {
                                if (filled($state)) {
                                    $variantOptions = VariantOption::where('variant_id', $state)->get();
                                    $repeaterItems = [];

                                    foreach ($variantOptions as $option) {
                                        $repeaterItems[] = [
                                            'id' => $option->id,
                                            'name' => $option->name,
                                            'price' => $option->price,
                                            'cost' => $option->cost,
                                            'sku' => $option->sku,
                                            'barcode' => $option->barcode,
                                        ];
                                    }
                                    $set('variant_option_json', $repeaterItems);
                                }
                            })
                            // ->relationship('variant', 'name')
                            ->options(Variant::all()->pluck('name', 'id'))
                            ->placeholder('Select predefined variant')
                            ->hint('Select to use predefined options')->columns(4)
                            ->searchable(),

                        Repeater::make('variant_option_json')
                            ->label('Variant options')
                            ->hidden(function (Get $get) {
                                $enableOptions = boolval($get('variants_enabled'));

                                if ($enableOptions) {
                                    return false;
                                }

                                return true;
                            })
                            ->table([
                                TableColumn::make('name')->markAsRequired(),
                                TableColumn::make('price'),
                                TableColumn::make('cost'),
                                TableColumn::make('sku'),
                                TableColumn::make('barcode'),
                            ])

                            ->schema([
                                // // Hidden id
                                Hidden::make('id')
                                    // Outlet-price rows need the stable variant ID before the
                                    // item is saved for the first time. Generating it only while
                                    // dehydrating made the selector empty on the create form.
                                    ->default(fn (): string => (string) Ulid::generate())
                                    ->dehydrateStateUsing(fn (?string $state): string => $state ?: (string) Ulid::generate()),
                                Hidden::make('inventory_id')
                                    ->dehydrateStateUsing(fn (?string $state): ?string => $state ?? null),
                                TextInput::make('name')
                                    ->columnSpan(1)
                                    ->required()
                                    ->placeholder('Ex: Small')
                                    ->label('Option name'),

                                TextInput::make('price')
                                    ->columnSpan(1)
                                    ->placeholder('0.00')
                                    ->mask(RawJs::make('$money($input)'))
                                    ->stripCharacters(',')
                                    ->numeric()
                                    ->prefix('RM')
                                    ->visible(fn (Get $get): bool => ! (bool) $get('../../outlet_pricing_enabled')),

                                TextInput::make('cost')
                                    ->columnSpan(1)
                                    ->placeholder('0.00')
                                    ->mask(RawJs::make('$money($input)'))
                                    ->stripCharacters(',')
                                    ->numeric()
                                    ->prefix('RM'),

                                TextInput::make('sku')
                                    ->columnSpan(1)
                                    ->placeholder('SKU')
                                    ->label('SKU'),

                                TextInput::make('barcode')
                                    ->columnSpan(1)
                                    ->placeholder('Barcode')
                                    ->rules(function ($component, $get) {
                                        return [
                                            new UniqueBarcodeInCompany(
                                                Auth::user()->staff->company_id,
                                                $component->getRecord()?->id,
                                                'items'
                                            ),
                                            function ($attribute, $value, $fail, $component) use ($get) {
                                                // Only validate if value is not empty
                                                if (! $value) {
                                                    return;
                                                }

                                                $primaryBarcode = $get('../../barcode');

                                                // Check against primary barcode (only if primary barcode exists)
                                                if ($primaryBarcode && $value === $primaryBarcode) {
                                                    $fail('Variant barcode cannot be the same as item barcode.');

                                                    return;
                                                }

                                                // Get all repeater items
                                                $repeaterItems = $get('../../variant_option_json') ?? [];

                                                // Count occurrences of this barcode
                                                $count = 0;
                                                foreach ($repeaterItems as $item) {
                                                    if (! empty($item['barcode']) && $item['barcode'] === $value) {
                                                        $count++;
                                                    }
                                                }

                                                if ($count > 1) {
                                                    $fail('This barcode is already used in another variant item.');
                                                }
                                            },
                                        ];
                                    })
                                    ->label('Barcode'),

                            ])
                            ->reorderable()
                            ->minItems(1)
                            ->columnSpan('full')
                            ->compact()
                            ->addAction(
                                fn ($action) => $action
                                    ->icon('heroicon-o-plus')
                                    ->label('Add variant option'),
                            )
                            ->orderColumn('order_column'),
                    ]),

                // outlets
                Section::make('Outlets')
                    ->icon('fas-store')
                    ->columnSpanFull()
                    ->collapsible()
                    ->schema([

                        Placeholder::make('outlet_status')
                            ->columnSpanFull()
                            ->hiddenLabel()
                            ->hidden(Outlet::count() > 0)
                            ->content(new HtmlString('
                    <div class="flex flex-col justify-center items-center">
                        <h1 class="text-md font-bold text-gray-500">No outlet yet</h1>
                        <p class="text-gray-300">To create an outlet, go to Outlet > Outlets<p/>
                    </div>
                ')),

                        CheckboxList::make('outlet_options')
                            ->required()
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function (mixed $state, Get $get, Set $set): void {
                                if (! $get('outlet_pricing_enabled')) {
                                    return;
                                }

                                $set('outlet_price_values', self::fillMissingOutletPriceValues(
                                    $get('outlet_price_values') ?? [],
                                    is_array($state) ? $state : [],
                                    (bool) $get('variants_enabled'),
                                    $get('variant_option_json') ?? [],
                                    $get('price'),
                                ));
                            })
                            ->relationship('outlets', 'name')
                            ->gridDirection('row')
                            ->required()
                            ->columnSpanFull()
                            ->columns(4)
                            ->hiddenLabel()
                            ->bulkToggleable()
                            ->selectAllAction(
                                fn ($action) => $action->label('Select all outlets'),
                            ),
                    ]),

                Section::make('Outlet price overrides')
                    ->description('Set a price for each selected store, or leave it blank for open price. Store and variant rows are generated automatically.')
                    ->columnSpanFull()
                    ->collapsible()
                    ->columns(fn (Get $get): array => [
                        'default' => (bool) $get('variants_enabled') ? 3 : 2,
                    ])
                    ->visible(fn (Get $get): bool => (bool) $get('outlet_pricing_enabled') && ! empty($get('outlet_options') ?? []))
                    ->schema(fn (Get $get): array => self::outletPriceFields(
                        $get('outlet_options') ?? [],
                        (bool) $get('variants_enabled'),
                        $get('variant_option_json') ?? [],
                        $get('price'),
                    )),

                // modifiers
                Section::make('Modifiers')
                    ->collapsible()
                    ->columns(1)
                    ->description('Leave "Required Options" empty for optional modifiers.')
                    ->columnSpanFull()
                    ->schema([
                        Placeholder::make('modifier_status')
                            ->columnSpanFull()
                            ->hiddenLabel()
                            ->hidden(Modifier::count() > 0)
                            ->content(new HtmlString('
                        <div class="flex flex-col justify-center items-center">
                            <h1 class="text-md font-bold text-gray-500">No modifier yet</h1>
                            <p class="text-gray-300">To create a modifier, go to Items > Modifier<p/>
                        </div>
                    ')),

                        Repeater::make('modifiers_config')
                            ->hiddenLabel()
                            ->columnSpanFull()
                            ->defaultItems(0)
                            ->reorderable(false)
                            ->addActionLabel('Add Modifier')
                            ->addActionAlignment(Alignment::End)
                            ->table([
                                TableColumn::make('Modifier')->markAsRequired(),
                                TableColumn::make('Required Options'),
                            ])
                            ->schema([
                                Select::make('modifier_id')
                                    ->options(function () {
                                        return Modifier::all()->mapWithKeys(function ($modifier) {
                                            $optionCount = $modifier->modifierOptions()->count();

                                            return [$modifier->id => "{$modifier->name} ({$optionCount} options)"];
                                        });
                                    })
                                    ->required()
                                    ->live()
                                    ->distinct()
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                    ->searchable(),

                                TextInput::make('required_num')
                                    ->placeholder('Optional')
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(function (Get $get) {
                                        $modifierId = $get('modifier_id');
                                        if (! $modifierId) {
                                            return 100;
                                        }
                                        $modifier = Modifier::find($modifierId);

                                        return $modifier ? $modifier->modifierOptions()->count() : 100;
                                    }),
                            ])
                            ->afterStateHydrated(function ($component, $state, $record) {
                                if ($record && $record->modifiers) {
                                    $modifiersConfig = $record->modifiers->map(function ($modifier) {
                                        return [
                                            'modifier_id' => $modifier->id,
                                            'required_num' => $modifier->pivot->required_num,
                                        ];
                                    })->toArray();
                                    $component->state($modifiersConfig);
                                }
                            }),
                    ]),

                // item representations

                Section::make('Representation On POS')
                    ->columnSpanFull()
                    ->relationship('itemRepresentation')
                    ->mutateRelationshipDataBeforeSaveUsing(function (array $data, $record): array {

                        if ($data['use_image'] == false && $record->itemRepresentation->image_path != null) {
                            Storage::disk('item')->delete($record->itemRepresentation->image_path);
                            $data['image_path'] = null;
                        }

                        return $data;
                    })
                    ->collapsible()
                    ->columns(2)
                    ->schema([

                        Toggle::make('use_image')
                            ->label('Use Image')
                            ->default(false)
                            // ->afterStateHydrated(function ($component, $state, $record) {
                            //     if ($record != null) {
                            //         $component->state($record->image_path != null);
                            //     }
                            // })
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

                            ->iconSize(IconSize::Large) // Small | Medium | Large | (string - sm | md | lg)
                            ->iconPosition(IconPosition::Before) // Before | After | (string - before | after)
                            ->alignment(Alignment::Center) // Start | Center | End | (string - start | center | end)
                            ->extraCardsAttributes([ // Extra Attributes to add to the card HTML element
                                'class' => 'rounded-xl flex-wrap items-center gap-1',
                            ])
                            ->color('primary')
                            ->columns(3),

                        FileUpload::make('image_path')
                            ->required()
                            ->hidden(fn ($get) => $get('use_image') == false)
                            ->label('Image')
                            ->image()
                            ->imageEditor()
                            ->imageResizeMode('cover')
                            ->imageCropAspectRatio('1')
                            ->imageResizeTargetWidth('500')
                            ->imageResizeTargetHeight('500')
                            ->disk('item')
                            ->downloadable()
                            ->directory(auth()->user()->staff->company_id.'/item-representation')
                            ->openable()
                            ->visibility('public')
                            ->storeFileNamesIn('image_name')
                            ->hint('Allowed file: jpg, jpeg, png')
                            ->key('image_path'),
                    ]),
            ]);
    }

    /**
     * Generate stable price fields from the selected outlets and variants.
     * This is intentionally read-only with respect to Livewire state.
     *
     * @param  array<int, string>  $outletIds
     * @param  array<int, array<string, mixed>>  $variants
     * @return array<int, Component>
     */
    public static function outletPriceFields(array $outletIds, bool $variantsEnabled, array $variants, mixed $basePrice = null): array
    {
        $outletIds = collect($outletIds)
            ->filter(fn ($outletId): bool => filled($outletId))
            ->map(fn ($outletId): string => (string) $outletId)
            ->values();

        $priceTargets = $variantsEnabled
            ? collect($variants)
                ->filter(fn (array $variant): bool => filled($variant['id'] ?? null))
                ->map(fn (array $variant): array => [
                    'state_key' => (string) $variant['id'],
                    'name' => (string) ($variant['name'] ?? $variant['id']),
                    'price' => $variant['price'] ?? null,
                ])
                ->values()
            : collect([['state_key' => '_base', 'name' => '', 'price' => $basePrice]]);

        if ($outletIds->isEmpty() || $priceTargets->isEmpty()) {
            return [];
        }

        $outletNames = Outlet::query()
            ->whereIn('id', $outletIds->all())
            ->pluck('name', 'id');

        $priceFields = $outletIds
            ->flatMap(function (string $outletId) use ($priceTargets, $outletNames, $variantsEnabled) {
                return $priceTargets->flatMap(function (array $target) use ($outletId, $outletNames, $variantsEnabled): array {
                    $componentKey = $outletId.'_'.$target['state_key'];
                    $outletName = (string) ($outletNames->get($outletId) ?? 'selected store');
                    $priceContext = $variantsEnabled
                        ? "{$target['name']} at {$outletName}"
                        : $outletName;
                    $defaultPrice = self::outletPriceDefault($target['price'] ?? null);

                    return [
                        Placeholder::make('outlet_price_label_'.$componentKey)
                            ->hiddenLabel()
                            ->content($outletName),
                        ...($variantsEnabled ? [
                            Placeholder::make('outlet_price_variant_'.$componentKey)
                                ->hiddenLabel()
                                ->content($target['name']),
                        ] : []),
                        TextInput::make("outlet_price_values.{$outletId}.{$target['state_key']}")
                            ->label("Price for {$priceContext}")
                            ->hiddenLabel()
                            ->default($defaultPrice)
                            ->prefix('RM')
                            ->mask(RawJs::make('$money($input)'))
                            ->stripCharacters(',')
                            ->numeric()
                            ->minValue(0)
                            ->validationMessages([
                                'numeric' => "The price for {$priceContext} must be a number.",
                                'min' => "The price for {$priceContext} cannot be negative.",
                            ]),
                    ];
                });
            })
            ->all();

        return [
            Placeholder::make('outlet_price_store_header')
                ->hiddenLabel()
                ->content(new HtmlString('<strong>Store</strong>')),
            ...($variantsEnabled ? [
                Placeholder::make('outlet_price_variant_header')
                    ->hiddenLabel()
                    ->content(new HtmlString('<strong>Variant</strong>')),
            ] : []),
            Placeholder::make('outlet_price_value_header')
                ->hiddenLabel()
                ->content(new HtmlString('<strong>Price</strong>')),
            ...$priceFields,
        ];
    }

    public static function outletPriceDefault(mixed $price): ?string
    {
        return is_numeric($price) ? number_format((float) $price, 2, '.', '') : null;
    }

    /**
     * Fill only missing outlet-price form state. Existing values, including a
     * deliberate null for open price, are never overwritten.
     *
     * @param  array<string, array<string, mixed>>  $values
     * @param  array<int, string>  $outletIds
     * @param  array<int, array<string, mixed>>  $variants
     * @return array<string, array<string, mixed>>
     */
    public static function fillMissingOutletPriceValues(array $values, array $outletIds, bool $variantsEnabled, array $variants, mixed $basePrice = null): array
    {
        $outletIds = collect($outletIds)
            ->filter(fn ($outletId): bool => filled($outletId))
            ->map(fn ($outletId): string => (string) $outletId)
            ->values();

        $priceTargets = $variantsEnabled
            ? collect($variants)
                ->filter(fn (array $variant): bool => filled($variant['id'] ?? null))
                ->map(fn (array $variant): array => [
                    'state_key' => (string) $variant['id'],
                    'price' => $variant['price'] ?? null,
                ])
                ->values()
            : collect([['state_key' => '_base', 'price' => $basePrice]]);

        return $outletIds
            ->mapWithKeys(function (string $outletId) use ($values, $priceTargets): array {
                $outletValues = is_array($values[$outletId] ?? null) ? $values[$outletId] : [];

                foreach ($priceTargets as $target) {
                    $stateKey = $target['state_key'];

                    if (! array_key_exists($stateKey, $outletValues)) {
                        $outletValues[$stateKey] = self::outletPriceDefault($target['price']);
                    }
                }

                return [$outletId => $outletValues];
            })
            ->all();
    }

    /** @param array<int, array<string, mixed>> $overrides */
    public static function outletPriceValues(array $overrides): array
    {
        $values = [];

        foreach ($overrides as $override) {
            $outletId = (string) ($override['outlet_id'] ?? '');
            $stateKey = filled($override['variant_key'] ?? null)
                ? (string) $override['variant_key']
                : '_base';

            if ($outletId !== '') {
                $values[$outletId][$stateKey] = $override['selling_price'] ?? null;
            }
        }

        return $values;
    }

    /**
     * @param  array<string, array<string, mixed>>  $values
     * @param  array<int, array<string, mixed>>  $variants
     * @return array<int, array<string, mixed>>
     */
    public static function outletPriceOverrides(array $values, bool $variantsEnabled, array $variants): array
    {
        $variantKeys = $variantsEnabled
            ? collect($variants)->pluck('id')->filter()->map(fn ($id): string => (string) $id)->values()->all()
            : [''];

        return collect($values)
            ->flatMap(function ($outletValues, $outletId) use ($variantKeys, $variantsEnabled) {
                $outletValues = is_array($outletValues) ? $outletValues : [];

                return collect($variantKeys)->map(fn (string $variantKey): array => [
                    'outlet_id' => (string) $outletId,
                    'variant_key' => $variantKey,
                    'selling_price' => $outletValues[$variantsEnabled ? $variantKey : '_base'] ?? null,
                ]);
            })
            ->values()
            ->all();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            // ->modifyQueryUsing()
            ->columns([
                TextColumn::make('name')
                    ->sortable()
                    ->searchable(query: function ($query, $search) {
                        return $query->where('items.name', 'ilike', "%{$search}%");
                    }),
                // ->description(fn($record) => $record->description ?? null)
                // ->words(2)
                // ->wrap(),
                TextColumn::make('category.name')
                    ->sortable()
                    ->placeholder('Uncategorized')
                    ->searchable(query: function ($query, $search) {
                        return $query->orWhereHas('category', function ($q) use ($search) {
                            $q->where('categories.name', 'ilike', "%{$search}%");
                        });
                    }),
                TextColumn::make('price')
                    ->placeholder('Not set')
                    ->sortable()->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    ),
                TextColumn::make('cost')
                    ->sortable()
                    ->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ',',
                    ),
                TextColumn::make('sku')
                    ->wrap()
                    ->placeholder('N/A')
                    ->searchable(query: function ($query, $search) {
                        $keyword = trim((string) $search);

                        if ($keyword === '') {
                            return $query;
                        }

                        return $query->where(function ($itemQuery) use ($keyword) {
                            $itemQuery->where('items.sku', $keyword)
                                ->orWhere('items.barcode', $keyword)
                                ->orWhereJsonContains('variant_option_json', ['sku' => $keyword])
                                ->orWhereJsonContains('variant_option_json', ['barcode' => $keyword]);
                        });
                    }),
                ToggleColumn::make('tracking_enabled')
                    ->label('Tracking')
                    ->sortable()
                    ->disabled(false)
                    ->afterStateUpdated(function ($record, $state) {
                        if ($state) {
                            $record->enableTracking();
                        } else {
                            $inventoryIds = array_column($record->variant_option_json ?? [], 'inventory_id');
                            if ($record->inventory_id) {
                                $inventoryIds[] = $record->inventory_id;
                            }
                            // Filter out null/empty values
                            $inventoryIds = array_filter($inventoryIds);

                            if (! empty($inventoryIds)) {
                                Inventory::whereIn('id', $inventoryIds)
                                    ->update(['is_enabled' => false]);
                            }
                        }

                        Notification::make()
                            ->title('Inventory Tracking Updated')
                            ->body('The inventory tracking has been updated for this item.')
                            ->success()
                            ->send();
                    }),

            ])
            ->filters([
                SelectFilter::make('Outlet')
                    ->relationship('outlets', 'name')
                    ->searchable()
                    ->native(false),
                SelectFilter::make('Category')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload()
                    ->native(false),
                TernaryFilter::make('packaging_enabled')
                    ->label('Combo sets')
                    ->placeholder('All items')
                    ->trueLabel('Combo sets')
                    ->falseLabel('Regular items'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkAction::make('change_outlets')
                    ->label('Change outlets')
                    ->icon('fas-store')
                    ->color('gray')
                    ->modalHeading('Change outlets')
                    ->modalDescription('The selected outlets will replace the current outlets of every selected item. Inventory of items with *Tracking Enabled* will be synced to the new outlets as well.')
                    ->modalSubmitActionLabel('Update outlets')
                    ->schema([
                        CheckboxList::make('outlet_ids')
                            ->label('Outlets')
                            ->options(fn () => Outlet::orderBy('name')->pluck('name', 'id'))
                            ->required()
                            ->searchable()
                            ->bulkToggleable()
                            ->columns(2)
                            ->selectAllAction(
                                fn ($action) => $action->label('Select all outlets'),
                            ),
                    ])
                    ->action(function (Collection $records, array $data) {
                        $outletIds = $data['outlet_ids'];

                        DB::transaction(function () use ($records, $outletIds) {
                            foreach ($records as $record) {
                                $record->outlets()->sync($outletIds);
                                app(ItemPackagingService::class)->validateOutletCoverage($record);

                                if ($record->tracking_enabled) {
                                    // same as EditItem: keep inventory outlets in sync with the item
                                    $record->enableTracking();
                                }
                            }
                        });

                        Notification::make()
                            ->title('Outlets updated')
                            ->body("{$records->count()} item(s) assigned to ".count($outletIds).' outlet(s).')
                            ->success()
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),

                BulkAction::make('change_tracking')
                    ->label('Change tracking')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->color('gray')
                    ->modalHeading('Change inventory tracking')
                    ->modalDescription('Enable or disable inventory tracking for every selected item. Disabling keeps the existing inventory so tracking can be re-enabled later.')
                    ->modalSubmitActionLabel('Update tracking')
                    ->schema([
                        Radio::make('tracking_enabled')
                            ->label('Inventory tracking')
                            ->options([
                                1 => 'Enable tracking',
                                0 => 'Disable tracking',
                            ])
                            ->default(1)
                            ->required(),
                    ])
                    ->action(function (Collection $records, array $data) {
                        $enable = (bool) $data['tracking_enabled'];

                        // only touch items whose state actually changes
                        $records = $records->filter(fn (Item $record) => (bool) $record->tracking_enabled !== $enable);

                        DB::transaction(function () use ($records, $enable) {
                            foreach ($records as $record) {
                                $record->update(['tracking_enabled' => $enable]);

                                if ($enable) {
                                    $record->enableTracking();
                                } else {
                                    $record->disableTracking();
                                }
                            }
                        });

                        Notification::make()
                            ->title('Inventory tracking updated')
                            ->body("Tracking {$records->count()} item(s) ".($enable ? 'enabled.' : 'disabled.'))
                            ->success()
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),

                DeleteBulkAction::make()
                    ->successNotificationTitle('Items deleted')
                    ->requiresConfirmation()
                    ->modalIcon('heroicon-o-trash')
                    ->icon('heroicon-o-trash')
                    ->label('Delete items')
                    ->modalDescription('Are you sure you\'d like to delete these item? This cannot be undone. Please note that Items with *Tracking Enabled* cannot be deleted. Please disable tracking first ')
                    ->modalSubmitActionLabel('Yes, delete it')
                    ->before(function ($records, $action) {

                        foreach ($records as $record) {

                            // BLOCK if tracking is enabled
                            if ($record->tracking_enabled) {

                                $action->halt();
                                Notification::make()

                                    ->danger()

                                    ->title('Cannot delete item')
                                    ->body("Item '{$record->name}' cannot be deleted because tracking is enabled.")
                                    ->send();

                                return;
                            }
                        }
                        // SAFE TO PROCEED — only detach relationships
                        $records->each(function ($record) {
                            $record->outlets()->detach();
                            $record->taxes()->detach();
                            $record->modifiers()->detach();
                            $record->discounts()->detach();

                            if ($record->itemRepresentation) {
                                $record->itemRepresentation->delete();
                            }
                        });
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListItems::route('/'),
            'create' => CreateItem::route('/create'),
            'edit' => EditItem::route('/{record}/edit'),
        ];
    }
}
