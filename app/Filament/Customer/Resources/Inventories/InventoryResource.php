<?php

namespace App\Filament\Customer\Resources\Inventories;

use App\Enums\ItemSoldByEnum;
use App\Enums\TransactionTypeEnum;
use App\Filament\Customer\Resources\Inventories\Pages\ListInventories;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\Supplier;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Throwable;

class InventoryResource extends Resource
{
    protected static ?string $model = Inventory::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Inventory';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cube';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->modifyQueryUsing(fn($query) => $query->where('is_enabled', true))
            ->columns([
                TextColumn::make('no')
                    ->rowIndex(),

                TextColumn::make('name')
                    ->label('Item')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $keyword = trim($search);
                        $search = "%{$keyword}%";

                        return $query->where(function (Builder $query) use ($search, $keyword) {
                            $query->where('name', 'like', $search)
                                ->orWhereHas('item', function (Builder $itemQuery) use ($search) {
                                    $itemQuery->where('sku', 'like', $search)
                                        ->orWhere('barcode', 'like', $search);
                                })
                                ->orWhereExists(function ($itemQuery) use ($search, $keyword) {
                                    $itemQuery->selectRaw('1')
                                        ->from('items')
                                        ->where(function ($inventoryLinkQuery) {
                                            $inventoryLinkQuery
                                                ->whereColumn('items.inventory_id', 'inventories.id')
                                                ->orWhereRaw('items.variant_option_json like CONCAT(\'%"inventory_id":"\', inventories.id, \'"%\')')
                                                ->orWhereRaw('items.variant_option_json like CONCAT(\'%"inventory_id": "\', inventories.id, \'"%\')');
                                        })
                                        ->where(function ($itemSearchQuery) use ($search, $keyword) {
                                            $itemSearchQuery
                                                ->where('items.sku', 'like', $search)
                                                ->orWhere('items.barcode', 'like', $search)
                                                ->orWhereRaw(
                                                    "JSON_UNQUOTE(JSON_EXTRACT(items.variant_option_json, REPLACE(JSON_UNQUOTE(JSON_SEARCH(items.variant_option_json, 'one', ?, NULL, '$[*].sku')), '.sku', '.inventory_id'))) = inventories.id",
                                                    [$keyword]
                                                )
                                                ->orWhereRaw(
                                                    "JSON_UNQUOTE(JSON_EXTRACT(items.variant_option_json, REPLACE(JSON_UNQUOTE(JSON_SEARCH(items.variant_option_json, 'one', ?, NULL, '$[*].barcode')), '.barcode', '.inventory_id'))) = inventories.id",
                                                    [$keyword]
                                                );
                                        });
                                });
                        });
                    })
                    ->sortable(),

                TextColumn::make('barcode')
                    ->label('Barcode')
                    ->sortable(),

                TextColumn::make('category.name')
                    ->label('Category')
                    ->sortable(),

                TextColumn::make('current_quantity')
                    ->label('Quantity')
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('last_cost')
                    ->prefix('RM ')
                    ->label('Cost/Item')
                    ->numeric(decimalPlaces: 2)
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('item_value')
                    ->label('Item Value')
                    ->prefix('RM ')
                    ->numeric(decimalPlaces: 2)
                    ->alignCenter()
                    ->getStateUsing(fn ($record) => $record->current_quantity * ($record->last_cost ?? 0))
                    ->sortable(query: function ($query, string $direction) {
                        return $query->orderByRaw('current_quantity * COALESCE(last_cost, 0) ' . $direction);
                    }),



                TextColumn::make('selling_price')
                    ->prefix('RM ')
                    ->label('Selling Price')
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('outlets')
                    ->relationship('outlets', 'name')
                    ->multiple()
                    ->label('Outlets')
                    ->preload()
                    ->native(false),

                SelectFilter::make('category_id')
                    ->relationship('category', 'name')
                    ->multiple()
                    ->label('Category')
                    ->preload()
                    ->native(false),



            ])
            ->recordActions([
                Action::make('stockDetails')
                    ->label('Stock Details')
                    ->icon('heroicon-o-eye')
                    ->slideOver()
                    ->modalHeading(fn(Inventory $record) => 'Stock Details - ' . $record->name)
                    ->modalDescription('Stock levels across all outlets')
                    ->modalWidth('xl')
                    ->schema([
                        Section::make('Outlet Stock Levels')
                            ->columns(1)
                            ->schema([
                                Repeater::make('outlets_stock')
                                    ->relationship('outlets')
                                    ->schema([
                                        Grid::make(2)
                                            ->schema(
                                                [
                                                    TextInput::make('name')
                                                        ->label('Outlet')
                                                        ->hiddenLabel()
                                                        ->columnSpan(1)
                                                        ->formatStateUsing(fn($record) => $record->name)
                                                        ->disabled(),
                                                    TextInput::make('current_quantity')
                                                        ->label('Quantity')
                                                        ->hiddenLabel()
                                                        ->columnSpan(1)
                                                        ->formatStateUsing(fn($record) => $record->pivot->current_quantity)
                                                        ->numeric()
                                                        ->disabled(),
                                                ]
                                            ),

                                    ])
                                    ->disabled()
                                    ->columns(1),
                            ]),
                    ])
                    ->fillForm(function (Inventory $record) {
                        return [
                            'outlets_stock' => $record->outlets->map(function ($outlet) {
                                return [
                                    'name' => $outlet->name,
                                    'current_quantity' => $outlet->pivot->current_quantity,
                                ];
                            })->toArray(),
                        ];
                    })->modalSubmitAction(false)
                    ->modalCancelAction(false),

                Action::make('stockAdjustment')
                    ->label('Adjust Stock')
                    ->icon('heroicon-o-arrow-path-rounded-square')
                    ->modalHeading(fn(Inventory $record) => 'Stock Adjustment - ' . $record->item?->name . ($record->variant?->name ? ' (' . $record->variant->name . ')' : ''))
                    ->modalWidth('7xl')
                    ->fillForm(function (Inventory $record, $action) {

                        // ---- GET THE ITEM (normal or variant owner) ----
                        $item = Item::where('inventory_id', $record->id)
                            ->orWhere('variant_option_json', 'like', '%"inventory_id":"' . $record->id . '"%')// testing safe
                            ->orWhere('variant_option_json', 'like', '%"inventory_id": "' . $record->id . '"%') //production safe
                            ->first();
                            // dd($item, $record->id);

                        // If somehow no item found, avoid errors
                        if (! $item) {
                            Notification::make()
                                ->title('Item not found')
                                ->body('Unable to find item associated with this inventory.')
                                ->danger()
                                ->send();

                            $action->cancel();

                            return [];
                        }

                        // ---- EXTRACT VARIANT IF THIS INVENTORY BELONGS TO A VARIANT ----
                        // Decode JSON if it's a string
                        $variantOptions = is_array($item->variant_option_json)
                            ? $item->variant_option_json
                            : json_decode($item->variant_option_json ?? '[]', true);

                        // Filter with case-insensitive comparison
                        $variantList = array_filter(
                            $variantOptions,
                            fn($u) => isset($u['inventory_id']) && strcasecmp($u['inventory_id'], $record->id) === 0
                        );
                        // dd($variantList,$variantOptions);
                        // Get cost safely from variant if exists
                        $variantCost = null;

                        if (!empty($variantList)) {
                            $firstKey = array_key_first($variantList);        // Old or new data safe
                            $variantCost = $variantList[$firstKey]['cost'] ?? null;
                        }

                        // Fallback to item base cost
                        $unitCost = $variantCost ?? $item->cost ?? 0.00;


                        // ---- RETURN CLEAN STATE ----
                        return [
                            'type'             => TransactionTypeEnum::Adjustment()->value,
                            'company_id'       => $record->company_id,
                            'inventory_id'     => $record->id,
                            'quantity'         => $record->current_quantity,
                            'stock_after'      => $record->current_quantity,
                            'counted_quantity' => 0.000,
                            'unit_cost'        => number_format($unitCost, 2, '.', ''),
                            'total_cost'       => 0.000,
                            'measurement'      => ItemSoldByEnum::from($item->sold_by)->label,
                        ];
                    })

                    ->schema([
                        Section::make('Stock Details')
                            ->schema([
                                Select::make('type')
                                    ->label('Adjustment Type')
                                    ->live(onBlur: true)
                                    ->native(false)
                                    ->options(TransactionTypeEnum::toArray())
                                    ->required(),

                                TextInput::make('Item Name')
                                    ->disabled()
                                    ->formatStateUsing(fn(Inventory $record) => $record->name),

                                Select::make('outlet_id')
                                    ->options(fn(Inventory $record) => $record->outlets()->get()->pluck('name', 'id'))
                                    ->label('Outlet')
                                    ->searchable()
                                    ->live()
                                    ->native(false)
                                    ->afterStateUpdated(function ($set, $state, $record) {
                                        $outlet = $record->outlets()->where('outlet_id', $state)->first();
                                        $set('quantity', $outlet ? $outlet->pivot->current_quantity : 0.000);
                                        $set('stock_after', $outlet ? $outlet->pivot->current_quantity : 0.000);
                                        $set('counted_quantity', 0.000);
                                    })
                                    ->required(),

                                Select::make('reason')
                                    ->required()
                                    ->options(function ($get) {
                                        $adjustment = [
                                            'Stock Count' => 'Stock Count',
                                        ];

                                        $add = [
                                            'Receiving Item' => 'Receiving Item',
                                        ];

                                        $reduce = [
                                            'Damage' => 'Damage',
                                            'Lost' => 'Lost',
                                            'Return' => 'Return',
                                            'Expired' => 'Expired',
                                            'Internal Use' => 'Internal Use',
                                        ];

                                        if ($get('type') == TransactionTypeEnum::Adjustment()->value) {
                                            return $adjustment;
                                        } elseif ($get('type') == TransactionTypeEnum::In()->value) {
                                            return $add;
                                        } elseif ($get('type') == TransactionTypeEnum::Out()->value) {
                                            return $reduce;
                                        } else {
                                            return $adjustment;
                                        }
                                    })->searchable(),

                                Textarea::make('notes')
                                    ->columnSpanFull()
                                    ->label('Notes')
                                    ->rows(3)
                                    ->autosize(),

                            ]),

                        Section::make('Adjustment Details')
                            ->columns(4)
                            ->schema([

                                Hidden::make('inventory_id'),
                                Hidden::make('company_id'),

                                Select::make('supplier_id')
                                    ->columnSpan(2)
                                    ->options(function ($get) {
                                        if ($get('outlet_id')) {
                                            return Supplier::whereHas('outlets', function ($query) use ($get) {
                                                $query->where('outlet_id', $get('outlet_id'));
                                            })->get()->pluck('name', 'id');
                                        } else {
                                            return [];
                                        }
                                    })
                                    ->label('Supplier')
                                    ->searchable()
                                    ->nullable(),

                                Select::make('measurement')
                                    ->label('Measurement Type')
                                    ->columnSpan(2)
                                    ->options([
                                        'Item' => 'Item',
                                        'Measurement' => 'Measurement',
                                    ])->disabled(),

                                TextInput::make('quantity')
                                    ->label('Current Quantity')
                                    ->numeric()
                                    ->readOnly(),

                                TextInput::make('counted_quantity')
                                    ->label(function ($get) {
                                        $type = $get('type');
                                        if ($type == TransactionTypeEnum::In()->value) {
                                            return 'Quantity Added';
                                        } elseif ($type == TransactionTypeEnum::Out()->value) {
                                            return 'Quantity Removed';
                                        } else {
                                            return 'Counted Quantity';
                                        }
                                    })
                                    ->live(onBlur: true)
                                    ->default(0.000)
                                    ->numeric()
                                    ->required()
                                    ->maxValue(function ($get) {
                                        $type = $get('type');
                                        if ($type == TransactionTypeEnum::Out()->value) {
                                            return $get('quantity');
                                        }

                                        return null;
                                    })
                                    ->afterStateUpdated(function (callable $set, callable $get, $state) {
                                        $type = $get('type');
                                        $current = $get('quantity') ?? 0;
                                        $unitCost = $get('unit_cost') ?? 0.000;

                                        if ($type == TransactionTypeEnum::In()->value) {
                                            $set('stock_after', $current + $state);
                                            $totalCost = $unitCost * $state; // Cost of added quantity
                                            $set('difference_quantity', $state);
                                        } elseif ($type == TransactionTypeEnum::Out()->value) {
                                            $set('stock_after', $current - $state);
                                            $totalCost = $unitCost * $state; // Cost of removed quantity
                                            $set('difference_quantity', -$state);
                                        } else {
                                            $set('stock_after', $state);
                                            $differenceQty = abs($state - $current);
                                            $totalCost = $unitCost * $differenceQty; // Cost of the difference
                                            $set('difference_quantity', $state - $current);
                                        }

                                        $set('total_cost', number_format($totalCost, 2, '.', ''));
                                    }),

                                TextInput::make('stock_after')
                                    ->label('Quantity After Adjustment')
                                    ->numeric()
                                    ->readOnly(),

                                Hidden::make('difference_quantity'),

                                TextInput::make('unit_cost')
                                    ->label('Unit Cost ')
                                    ->prefix('RM ')
                                    ->live()
                                    ->numeric()
                                    ->afterStateUpdated(function (callable $set, callable $get, $state) {
                                        $type = $get('type');
                                        $current = $get('quantity') ?? 0;
                                        $countedQty = $get('counted_quantity') ?? 0;

                                        // Calculate total cost based on the quantity being added/removed
                                        if ($type == TransactionTypeEnum::In()->value) {
                                            $totalCost = $state * $countedQty;
                                        } elseif ($type == TransactionTypeEnum::Out()->value) {
                                            $totalCost = $state * $countedQty;
                                        } else {
                                            $stockAfter = $get('stock_after') ?? 0;
                                            $differenceQty = abs($stockAfter - $current);
                                            $totalCost = $state * $differenceQty;
                                        }

                                        $set('total_cost', number_format($totalCost, 2, '.', ''));
                                    }),

                                TextInput::make('total_cost')
                                    ->label('Total Cost ')
                                    ->prefix('RM ')
                                    ->readOnly()
                                    ->numeric(),

                            ]),
                    ])
                    ->action(function (array $data, Inventory $record) {
                        $staff = Auth::user()?->staff;

                        if (! $staff) {
                            Notification::make()
                                ->title('Unable to record stock adjustment.')
                                ->body('The current user is not linked to a staff profile.')
                                ->danger()
                                ->send();

                            return;
                        }

                        try {

                            $record->adjustStock($data);

                            Notification::make()
                                ->title('Stock adjusted successfully')
                                ->success()
                                ->send();
                        } catch (Throwable $exception) {
                            report($exception);

                            Notification::make()
                                ->title('Stock adjustment failed')
                                ->body($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    })
                    ->slideOver(),

                Action::make('viewTransactions')
                    ->label('History')
                    ->icon('heroicon-o-clock')
                    ->url(fn(Inventory $record) => route('filament.customer.resources.inventory-transactions.index', ['tableSearch' => $record->name, 'id' => $record->id]))
                    ->openUrlInNewTab(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInventories::route('/'),
        ];
    }
}
