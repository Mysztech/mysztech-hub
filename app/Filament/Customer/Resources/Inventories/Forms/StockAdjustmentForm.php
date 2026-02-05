<?php

namespace App\Filament\Customer\Resources\Inventories\Forms;

use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Repeater;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Forms\Components\TextInput;
use RuntimeException;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\Outlet;
use App\Models\Staff;
use App\Models\Supplier;
use Closure;
use Filament\Forms;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StockAdjustmentForm
{
    public static function makeSchema(): array
    {
        return [
            Section::make('Stock adjustments')->schema([
                Grid::make(2)->schema([
                    Select::make('type')
                        ->label('Type')
                        ->options([
                            'in' => 'Stock-In',
                            'out' => 'Stock-Out',
                            'adjustment' => 'Adjustment',
                        ])
                        ->required(),
                    Select::make('reason')
                        ->label('Reason')
                        ->options([
                            'damage' => 'Damage',
                            'count' => 'Stock Count',
                            'receiving' => 'Receiving',
                            'transfer' => 'Transfer',
                            'other' => 'Other',
                        ])->searchable(),
                    Select::make('outlet_id')
                        ->label('Outlet')
                        ->options(fn() => Outlet::query()->pluck('name', 'id')->toArray())
                        ->searchable()
                        ->reactive()
                        ->required(),
                    Select::make('supplier_id')
                        ->label('Supplier')
                        ->options(fn() => Supplier::query()->pluck('name', 'id')->toArray())
                        ->searchable(),
                ]),
                Textarea::make('notes')
                    ->label('Notes')
                    ->columnSpanFull(),
            ]),
            Section::make('Products')->schema([
                Repeater::make('lines')
                    ->label('')
                    ->schema([
                        Grid::make(3)->schema([
                            Select::make('inventory_id')
                                ->label('Product')
                                ->options(fn(Get $get) => self::inventoryOptions($get('../../outlet_id')))
                                ->searchable()
                                ->required()
                                ->reactive()
                                ->afterStateUpdated(fn(Set $set, $state, Get $get) => self::populateInventoryDetails($set, $state, $get('../../outlet_id')))
                                ->columnSpan(2),
                            TextInput::make('measurement')
                                ->label('Measurement')
                                ->disabled()
                                ->dehydrated(false)
                                ->columnSpan(1),
                        ]),
                        Grid::make(3)->schema([
                            TextInput::make('current_stock')
                                ->label('Current stock')
                                ->disabled()
                                ->dehydrated(false)
                                ->columnSpan(1),
                            TextInput::make('counted_stock')
                                ->label('Counted stock')
                                ->numeric()
                                ->required()
                                ->live(onBlur: true)
                                ->reactive()
                                ->rules(fn(Get $get) => [
                                    function (string $attribute, $value, Closure $fail) use ($get): void {
                                        if ($value === null || $value === '') {
                                            return;
                                        }

                                        $type = $get('../../type') ?? $get('type');

                                        if ($type !== 'out') {
                                            return;
                                        }

                                        $currentStock = (float) ($get('current_stock') ?? 0);
                                        $parsedQuantity = (float) $value;

                                        if ($parsedQuantity > $currentStock) {
                                            $fail('Stock-Out quantity cannot exceed the current stock.');
                                        }
                                    },
                                ])
                                ->columnSpan(1),
                            TextInput::make('unit_cost')
                                ->label('Unit cost')
                                ->numeric()
                                ->nullable()
                                ->prefix('RM')
                                ->columnSpan(1),
                        ]),
                    ])
                    ->label('')
                    // ->reorderable(false)
                    // ->collapsed(false)
                    // ->defaultItems(1)
                    ->columnSpanFull(),
            ]),
        ];
    }

    public static function handleSubmission(array $data, Staff $staff): void
    {
        $lines = Collection::make($data['lines'] ?? [])->filter(fn($line) => ! empty($line['inventory_id']));

        if ($lines->isEmpty()) {
            throw new RuntimeException('Please add at least one product to adjust.');
        }

        DB::transaction(function () use ($data, $lines, $staff) {
            foreach ($lines as $line) {
                /** @var Inventory $inventory */
                $inventory = Inventory::query()->lockForUpdate()->findOrFail($line['inventory_id']);

                $rawQuantity = $line['counted_stock'] ?? null;

                if ($rawQuantity === null || $rawQuantity === '') {
                    throw new RuntimeException('Please enter how much stock to adjust for each product.');
                }

                // Get outlet-specific current stock from pivot table
                $outlet = $inventory->outlets()->where('outlet_id', $data['outlet_id'])->first();
                $currentStock = $outlet ? (float) $outlet->pivot->current_quantity : 0.0;
                $parsedQuantity = (float) $rawQuantity;

                $difference = 0.0;
                $finalStock = $currentStock;
                $transactionQuantity = 0.0;

                switch ($data['type']) {
                    case 'in':
                        if ($parsedQuantity <= 0) {
                            throw new RuntimeException('Stock-In quantity must be greater than zero.');
                        }

                        $difference = $parsedQuantity;
                        $transactionQuantity = $parsedQuantity;
                        $finalStock = $currentStock + $parsedQuantity;
                        break;

                    case 'out':
                        if ($parsedQuantity <= 0) {
                            throw new RuntimeException('Stock-Out quantity must be greater than zero.');
                        }

                        if ($parsedQuantity > $currentStock) {
                            throw new RuntimeException('Stock-Out quantity cannot exceed the current stock.');
                        }

                        $difference = -$parsedQuantity;
                        $transactionQuantity = $parsedQuantity;
                        $finalStock = $currentStock - $parsedQuantity;
                        break;

                    case 'adjustment':
                    default:
                        $difference = $parsedQuantity - $currentStock;
                        $transactionQuantity = $currentStock;
                        $finalStock = $parsedQuantity;
                        break;
                }

                $unitCost = $line['unit_cost'] ?? null;
                $totalCost = null;

                if ($unitCost !== null) {
                    if ($data['type'] === 'in') {
                        $totalCost = $unitCost * $transactionQuantity;
                    } elseif ($data['type'] === 'adjustment' && $difference > 0) {
                        $totalCost = $unitCost * $difference;
                    }
                }

                $transaction = new InventoryTransaction([
                    'company_id' => $inventory->company_id,
                    'outlet_id' => $data['outlet_id'],
                    'item_id' => $inventory->item_id,
                    'variant_id' => $inventory->variant_id,
                    'type' => $data['type'],
                    'reason' => $data['reason'] ?? null,
                    'quantity' => $transactionQuantity,
                    'counted_quantity' => $finalStock,
                    'difference_quantity' => $difference,
                    'unit_cost' => $unitCost,
                    'total_cost' => $totalCost,
                    'supplier_id' => $data['supplier_id'] ?? $inventory->default_supplier_id,
                    'performed_by_id' => $staff->id,
                    'performed_at' => now(),
                    'notes' => $data['notes'] ?? null,
                ]);

                $inventory->transactions()->save($transaction);

                // Update outlet-specific quantity in pivot table
                $inventory->outlets()->updateExistingPivot($data['outlet_id'], [
                    'current_quantity' => $finalStock,
                ]);

                // Update inventory total and last cost
                $inventory->forceFill([
                    'current_quantity' => $inventory->outlets()->sum('current_quantity'),
                    'last_cost' => $transaction->unit_cost ?? $inventory->last_cost,
                    'updated_by_id' => $staff->id,
                ])->save();
            }
        });
    }

    protected static function inventoryOptions(?string $outletId): array
    {
        $query = Inventory::query()->with(['item', 'variant'])
            ->where('company_id', auth()->user()->company_id);

        if ($outletId) {
            $query->whereHas('outlets', function ($q) use ($outletId) {
                $q->where('outlet_id', $outletId);
            });
        }

        return $query->get()->mapWithKeys(function (Inventory $inventory) {
            $name = $inventory->item?->name ?? 'Unnamed item';
            $variant = $inventory->variant?->name;
            $label = $variant ? $name . ' — ' . $variant : $name;
            return [$inventory->id => $label];
        })->toArray();
    }

    protected static function populateInventoryDetails(Set $set, ?string $inventoryId, ?string $outletId = null): void
    {
        if (! $inventoryId) {
            $set('measurement', null);
            $set('current_stock', null);
            $set('total_cost', null);
            return;
        }

        $inventory = Inventory::query()->with('item')->find($inventoryId);

        if (! $inventory) {
            return;
        }

        $set('measurement', $inventory->item?->sold_by === 'measurement' ? 'Measurement' : 'Item');

        // Get outlet-specific quantity from pivot table
        if ($outletId) {
            $outlet = $inventory->outlets()->where('outlet_id', $outletId)->first();
            $set('current_stock', $outlet ? $outlet->pivot->current_quantity : 0.000);
        } else {
            $set('current_stock', 0.000);
        }

        $set('total_cost', null);
    }
}
