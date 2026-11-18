<?php

namespace App\Filament\Customer\Resources\Inventories\Pages;

use App\Enums\ItemSoldByEnum;
use App\Enums\TransactionTypeEnum;
use App\Filament\Customer\Resources\Inventories\Concerns\HasInventoryAdjustmentSubmitGuard;
use App\Filament\Customer\Resources\Inventories\Exports\InventoryExporter;
use App\Filament\Customer\Resources\Inventories\InventoryResource;
use App\Jobs\RecalculateInventoryStockJob;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\Supplier;
use App\Services\Reports\ReportBuilder;
use Filament\Actions\Action;
use Filament\Actions\ExportAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Auth;
use Throwable;

class ListInventories extends ListRecords
{
    use HasInventoryAdjustmentSubmitGuard;

    protected static string $resource = InventoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()
                ->exporter(InventoryExporter::class)
                ->maxRows(ReportBuilder::MAX_ROWS),

            Action::make('recalculateStock')
                ->label('Recalculate Stock')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('Recalculate Stock')
                ->modalDescription('This recalculates inventory quantities from the transaction history and fixes any incorrect transaction records for your outlets. It may take a while for large datasets.')
                ->action(function () {
                    try {
                        RecalculateInventoryStockJob::dispatch(Auth::id());

                        Notification::make()
                            ->title('Stock recalculation queued')
                            ->body('Recalculating inventory quantities in the background. You\'ll get a notification here once it\'s done.')
                            ->success()
                            ->send();
                    } catch (Throwable $exception) {
                        report($exception);

                        Notification::make()
                            ->title('Stock recalculation failed')
                            ->body($exception->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            Action::make('stockAdjustment')
                ->label('Adjust Stock')
                ->icon('heroicon-o-arrow-path-rounded-square')
                ->modalHeading(fn () => 'Make a Stock Adjustment')
                ->modalWidth('7xl')
                ->fillForm([
                    'company_id' => Auth::user()->staff->company_id,
                ])
                ->schema([
                    Section::make('Stock Details')
                        ->schema([
                            Select::make('type')
                                ->label('Adjustment Type')
                                ->live()
                                ->native(false)
                                ->options(TransactionTypeEnum::toArray())
                                ->required(),

                            Select::make('inventory_id')
                                ->label('Item')
                                ->options(fn () => Inventory::all()->pluck('name', 'id'))
                                ->searchable()
                                ->preload()
                                ->live()
                                ->afterStateUpdated(function ($set, $state) {
                                    $item = Item::where('inventory_id', $state)
                                        ->orWhere('variant_option_json', 'like', '%'.$state.'%')->first();
                                    $variant = array_filter($item->variant_option_json ?? [], fn ($u) => $u['inventory_id'] == $state);

                                    // dd($item);
                                    if ($item) {
                                        $set('measurement', ItemSoldByEnum::from($item->sold_by)->label);
                                        // Set default unit cost
                                        $set('unit_cost', $variant[0]['cost'] ?? $item->cost);
                                        // Reset other fields
                                        $set('outlet_id', null);
                                        $set('quantity', 0.000);
                                        $set('stock_after', 0.000);
                                        $set('counted_quantity', 0.000);
                                    }
                                })
                                ->required(),

                            Select::make('outlet_id')
                                ->options(function ($get) {
                                    $inventoryId = $get('inventory_id');
                                    if ($inventoryId) {
                                        $inventory = Inventory::find($inventoryId);
                                        if ($inventory) {
                                            return $inventory->outlets()->get()->pluck('name', 'id');
                                        }
                                    }

                                    return [];
                                })
                                ->label('Outlet')
                                ->searchable()
                                ->live()
                                ->native(false)
                                ->afterStateUpdated(function ($set, $state, $get) {
                                    $record = Inventory::find($get('inventory_id'));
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
                                ->placeholder('Enter any notes regarding this stock adjustment...')
                                ->columnSpanFull()
                                ->label('Notes')
                                ->rows(3)
                                ->autosize(),

                        ]),

                    Section::make('Adjustment Details')
                        ->columns(4)
                        ->schema([

                            // Hidden::make('inventory_id'),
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
                                ->live()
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
                ->action(function (array $data) {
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

                        $record = Inventory::find($data['inventory_id']);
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
                ->modalSubmitAction(fn (Action $action) => $action->extraAttributes([
                    'x-bind:disabled' => self::quantityAfterAdjustmentIsPendingExpression(),
                ]))
                ->slideOver(),
        ];
    }
}
