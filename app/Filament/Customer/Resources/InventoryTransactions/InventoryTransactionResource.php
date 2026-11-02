<?php

namespace App\Filament\Customer\Resources\InventoryTransactions;

use App\Enums\TransactionTypeEnum;
use App\Filament\Customer\Resources\InventoryTransactions\Pages\ListInventoryTransactions;
use App\Models\InventoryTransaction;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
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
                        $date = Carbon::parse($state);

                        if ($date->isToday()) {
                            return 'Today - '.$date->format('M d, Y H:i A');
                        }

                        return $date->format('M d, Y H:i A');
                    })
                    ->sortable()
                    ->alignCenter()
                    ->searchable(),

                TextColumn::make('name')
                    ->formatStateUsing(fn ($state, $record) => $state == null ? $record->inventory->name : $state)
                    ->label('Item')
                    ->sortable()
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $keyword = trim($search);
                        $searchPattern = "%{$keyword}%";

                        return $query->where(function (Builder $query) use ($searchPattern, $keyword) {
                            $query->where('name', 'ilike', $searchPattern)
                                ->orWhereHas('inventory', fn (Builder $q) => $q->where('name', 'ilike', $searchPattern))
                                ->orWhereHas(
                                    'inventory.item',
                                    fn (Builder $q) => $q
                                        ->where('sku', 'ilike', $searchPattern)
                                        ->orWhere('barcode', 'ilike', $searchPattern)
                                        ->orWhereJsonContains('variant_option_json', ['sku' => $keyword])
                                        ->orWhereJsonContains('variant_option_json', ['barcode' => $keyword])
                                );
                        });
                    })
                    ->toggleable(),

                TextColumn::make('inventory.barcode')
                    ->label('Barcode')
                    ->alignCenter()
                    ->searchable()
                    ->toggleable()
                    ->default('—'),

                TextColumn::make('supplier.name')
                    ->label('Supplier')
                    ->sortable()
                    ->alignCenter()
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('outlet.name')
                    ->label('Outlet')
                    ->sortable()
                    ->alignCenter()
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('performedBy.user.name')
                    ->label('Employee')
                    ->sortable()
                    ->alignCenter()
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

                TextColumn::make('additions')
                    ->label('Additions')
                    ->alignCenter()
                    ->toggleable()
                    ->formatStateUsing(fn ($state) => $state !== null ? number_format($state, 3) : '—')
                    ->badge(fn ($state) => $state !== null)
                    ->color(fn ($state) => $state !== null ? 'success' : null)
                    ->alignCenter(),

                TextColumn::make('deductions')
                    ->label('Deductions')
                    ->alignCenter()
                    ->toggleable()
                    ->formatStateUsing(fn ($state) => $state !== null ? number_format($state, 3) : '—')
                    ->badge(fn ($state) => $state !== null)
                    ->color(fn ($state) => $state !== null ? 'danger' : null)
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
                    ->sortable()
                    ->summarize(Sum::make()->money('MYR')->hiddenLabel()),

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
                    ->options(TransactionTypeEnum::toArray())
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
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->user->name ?? 'Unknown')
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
                                fn (Builder $query, $date): Builder => $query->whereDate('performed_at', '>=', $date),
                            )
                            ->when(
                                $data['performed_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('performed_at', '<=', $date),
                            );
                    })
                    ->label('Date Range'),
            ])
            ->filtersFormColumns(2)
            ->defaultSort('performed_at', 'desc');
    }

<<<<<<< HEAD
    private static function reasonOptions(string|int|null $type): array
    {
        return InventoryTransaction::query()
            ->when(filled($type), fn (Builder $query) => $query->where('type', (string) $type))
            ->whereNotNull('reason')
            ->where('reason', '!=', '')
            ->distinct()
            ->orderBy('reason')
            ->pluck('reason')
            ->mapWithKeys(fn (string $reason): array => [$reason => self::reasonLabel($reason)])
            ->all();
    }

    public static function reasonLabel(?string $reason): ?string
    {
        if ($reason !== null && str_contains(strtoupper($reason), 'VOID ORDER')) {
            return str_ireplace('VOID ORDER', 'Returned Item', $reason);
        }

        return match ($reason) {
            'damage' => 'Damage',
            'count' => 'Stock Count',
            'receiving' => 'Receiving',
            'transfer' => 'Transfer',
            'other' => 'Other',
            default => $reason,
        };
    }

=======
>>>>>>> parent of 5b1be76 (Merge branch 'staging_v3' of https://github.com/developermysztechnology/mts-pos-system-v2 into syad-v4)
    public static function getPages(): array
    {
        return [
            'index' => ListInventoryTransactions::route('/'),
        ];
    }
}
