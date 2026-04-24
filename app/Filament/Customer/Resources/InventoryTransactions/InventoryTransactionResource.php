<?php

namespace App\Filament\Customer\Resources\InventoryTransactions;

use App\Enums\TransactionTypeEnum;
use App\Filament\Customer\Resources\InventoryTransactions\Pages\ListInventoryTransactions;
use App\Models\InventoryTransaction;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InventoryTransactionResource extends Resource
{
    protected static ?string $model = InventoryTransaction::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Inventory';

    protected static ?string $navigationLabel = 'Inventory History';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static ?int $navigationSort = 2;

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading('No inventory transactions found for this item yet.')
            ->columns([

                TextColumn::make('No')
                    ->rowIndex(),

                TextColumn::make('performed_at')
                    ->label('Date')
                    ->dateTime('M d, Y H:i A')
                    ->toggleable()
                    ->formatStateUsing(function ($state) {
                        $date = \Carbon\Carbon::parse($state);

                        if ($date->isToday()) {
                            return 'Today - ' . $date->format('M d, Y H:i A');
                        }

                        return $date->format('M d, Y H:i A');
                    })
                    ->sortable()
                    ->alignCenter()
                    ->wrap()
                    ->searchable(),

                TextColumn::make('name')
                    ->wrap()
                    ->formatStateUsing(fn($state, $record) => $state == null ? $record->inventory->name : $state)
                    ->label('Item')
                    ->sortable()
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $keyword = trim($search);
                        $search = "%{$keyword}%";

                        return $query->where(function (Builder $query) use ($search, $keyword) {
                            $query->where('name', 'like', $search)
                                ->orWhereHas('inventory', fn(Builder $inventoryQuery) => $inventoryQuery->where('name', 'like', $search))
                                ->orWhereHas('inventory.item', function (Builder $itemQuery) use ($search) {
                                    $itemQuery->where('sku', 'like', $search)
                                        ->orWhere('barcode', 'like', $search);
                                })
                                ->orWhereExists(function ($itemQuery) use ($search, $keyword) {
                                    $itemQuery->selectRaw('1')
                                        ->from('items')
                                        ->where(function ($inventoryLinkQuery) {
                                            $inventoryLinkQuery
                                                ->whereColumn('items.inventory_id', 'inventory_transactions.inventory_id')
                                                ->orWhereRaw('items.variant_option_json like CONCAT(\'%"inventory_id":"\', inventory_transactions.inventory_id, \'"%\')')
                                                ->orWhereRaw('items.variant_option_json like CONCAT(\'%"inventory_id": "\', inventory_transactions.inventory_id, \'"%\')');
                                        })
                                        ->where(function ($itemSearchQuery) use ($search, $keyword) {
                                            $itemSearchQuery
                                                ->where('items.sku', 'like', $search)
                                                ->orWhere('items.barcode', 'like', $search)
                                                ->orWhereRaw(
                                                    "JSON_UNQUOTE(JSON_EXTRACT(items.variant_option_json, REPLACE(JSON_UNQUOTE(JSON_SEARCH(items.variant_option_json, 'one', ?, NULL, '$[*].sku')), '.sku', '.inventory_id'))) = inventory_transactions.inventory_id",
                                                    [$keyword]
                                                )
                                                ->orWhereRaw(
                                                    "JSON_UNQUOTE(JSON_EXTRACT(items.variant_option_json, REPLACE(JSON_UNQUOTE(JSON_SEARCH(items.variant_option_json, 'one', ?, NULL, '$[*].barcode')), '.barcode', '.inventory_id'))) = inventory_transactions.inventory_id",
                                                    [$keyword]
                                                );
                                        });
                                });
                        });
                    })
                    ->toggleable(),

                TextColumn::make('supplier.name')
                    ->label('Supplier')
                    ->sortable()
                    ->wrap()
                    ->alignCenter()
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('outlet.name')
                    ->label('Outlet')
                    ->sortable()
                    ->wrap()
                    ->alignCenter()
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('performedBy.user.name')
                    ->label('Employee')
                    ->sortable()
                    ->alignCenter()
                    ->wrap()
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('type')
                    ->label('Transaction Type')
                    ->alignCenter()
                    ->toggleable()
                    ->formatStateUsing(function ($state, InventoryTransaction $record) {
                        $type = TransactionTypeEnum::from($state)->label;

                        return "{$type}";
                    })
                    ->sortable(),

                TextColumn::make('quantity')
                    ->label('Qty Before')
                    ->alignCenter()
                    ->numeric(decimalPlaces: 2)
                    ->toggleable()
                    ->sortable(),

                TextColumn::make('counted_quantity')
                    ->label('Additions')
                    ->alignCenter()
                    ->toggleable()
                    ->formatStateUsing(function ($state, $record) {
                        // Stock In - show counted_quantity
                        if ($record->type === TransactionTypeEnum::In()) {
                            return number_format((float) $state, 3);
                        }

                        // Stock Adjustment with positive difference - show the positive difference
                        if ($record->type === TransactionTypeEnum::Adjustment() && $record->difference_quantity > 0) {
                            return number_format((float) $record->difference_quantity, 3);
                        }

                        return '—';
                    })
                    ->badge(function ($state) {
                        // Only apply badge if it's not the em dash
                        return $state !== '—';
                    })
                    ->color(function ($state, $record) {
                        // Only apply color if it's not the em dash
                        if ($state === '—') {
                            return null;
                        }

                        // Green badge for Stock In and positive Stock Adjustment
                        if ($record->type === TransactionTypeEnum::In() ||
                            ($record->type === TransactionTypeEnum::Adjustment() && $record->difference_quantity > 0)
                        )
                        {
                            return 'success';
                        }

                        return null;
                    })
                    ->alignCenter(),

                TextColumn::make('difference_quantity')
                    ->label('Deductions')
                    ->alignCenter()
                    ->toggleable()
                    ->formatStateUsing(function ($state, InventoryTransaction $record) {
                        // Stock Out - show absolute value
                        if ($record->type === TransactionTypeEnum::Out()) {
                            return number_format(abs((float) $state), 3);
                        }

                        // Stock Adjustment with negative difference - show absolute value
                        if ($record->type === TransactionTypeEnum::Adjustment() && $record->difference_quantity < 0) {
                            return number_format(abs((float) $state), 3);
                        }

                        return '—';
                    })
                    ->badge(function ($state) {
                        // Only apply badge if it's not the em dash
                        return $state !== '—';
                    })
                    ->color(function ($state, $record) {
                        // Only apply color if it's not the em dash
                        if ($state === '—') {
                            return null;
                        }

                        // Red badge for Stock Out and negative Stock Adjustment
                        if (
                            $record->type === TransactionTypeEnum::Out() ||
                            ($record->type === TransactionTypeEnum::Adjustment() && $record->difference_quantity < 0)
                        ) {
                            return 'danger';
                        }

                        return null;
                    })
                    ->alignCenter(),

                TextColumn::make('unit_cost')
                    ->label('Unit Cost')
                    ->prefix('RM ')
                    ->alignCenter()
                    // ->money()
                    ->numeric(decimalPlaces: 2)
                    ->toggleable()
                    ->sortable(),

                TextColumn::make('total_cost')
                    ->label('Total Cost')
                    ->alignCenter()
                    ->toggleable()
                    ->prefix('RM ')
                    // ->money()
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),

                TextColumn::make('stock_after')
                    ->label('After Stock')
                    ->alignCenter()
                    ->numeric(decimalPlaces: 2)
                    ->toggleable()
                    ->sortable(),

                TextColumn::make('reason')
                    ->label('Reason')
                    ->alignCenter()
                    ->toggleable()
                    ->wrap()
                    ->formatStateUsing(function ($state) {
                        $reasonLabel = match ($state) {
                            'damage' => 'Damage',
                            'count' => 'Stock Count',
                            'receiving' => 'Receiving',
                            'transfer' => 'Transfer',
                            'other' => 'Other',
                            default => $state,
                        };

                        return $reasonLabel;
                    })
                    ->alignCenter(),

                TextColumn::make('notes')
                    ->label('Notes')
                    ->wrap()
                    ->toggleable()
                    ->limit(50)
                    ->searchable(),

                // TextColumn::make('created_at')
                //     ->label('Created')
                //     ->dateTime('M d, Y H:i A')
                //     ->sortable()
                //     ->alignCenter(),

            ])
            ->filters([
                SelectFilter::make('type')
                    ->native(false)
                    ->options([
                        'in' => 'Stock In',
                        'out' => 'Stock Out',
                        'adjustment' => 'Stock Adjustment',
                    ])
                    ->label('Transaction Type'),

                SelectFilter::make('reason')
                    ->native(false)
                    ->options([
                        'Stock Count' => 'Stock Count',
                        'Receiving Item' => 'Receiving Item',
                        'Damage' => 'Damage',
                        'Lost' => 'Lost',
                        'Return' => 'Return',
                        'Expired' => 'Expired',
                        'Internal Use' => 'Internal Use',
                    ])
                    ->label('Reason'),

                SelectFilter::make('outlet_id')
                    ->native(false)
                    ->relationship('outlet', 'name')
                    ->label('Outlet')
                    ->preload(),

                SelectFilter::make('supplier_id')
                    ->native(false)
                    ->relationship('supplier', 'name')
                    ->label('Supplier')
                    ->preload(),

                SelectFilter::make('performed_by_id')
                    ->native(false)
                    ->relationship('performedBy', 'id')
                    ->label('Employee')
                    ->indicator('Employee')
                    ->getOptionLabelFromRecordUsing(fn($record) => $record->user->name ?? 'Unknown')
                    ->preload()
                    ->searchable(),

                Filter::make('performed_at')
                    ->columnSpan(2)
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                DatePicker::make('performed_from')
                                    ->label('From'),
                                DatePicker::make('performed_until')
                                    ->label('To'),
                            ]),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['performed_from'],
                                fn(Builder $query, $date): Builder => $query->whereDate('performed_at', '>=', $date),
                            )
                            ->when(
                                $data['performed_until'],
                                fn(Builder $query, $date): Builder => $query->whereDate('performed_at', '<=', $date),
                            );
                    })
                    ->label('Date Range'),
            ])
            ->filtersFormColumns(2)
            ->defaultSort('performed_at', 'desc')
            ->paginated([10, 25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInventoryTransactions::route('/'),
        ];
    }
}
