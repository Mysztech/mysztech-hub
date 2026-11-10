<?php

namespace App\Filament\Customer\Resources\InventoryTransactions;

use App\Enums\TransactionTypeEnum;
use App\Filament\Customer\Resources\InventoryTransactions\Pages\ListInventoryTransactions;
use App\Models\InventoryTransaction;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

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
                    ->formatStateUsing(fn ($state) => self::reasonLabel($state))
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
                    ->label('Transaction Type')
                    ->modifyFormFieldUsing(fn (Select $field): Select => $field
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('../reason.value', null))),

                SelectFilter::make('reason')
                    ->native(false)
                    ->label('Reason')
                    ->modifyFormFieldUsing(fn (Select $field): Select => $field
                        ->options(fn (Get $get): array => self::reasonOptions($get('../type.value'))))
                    ->query(function (Builder $query, array $data): Builder {
                        $reason = $data['value'] ?? null;

                        if ($reason === 'RETURNED ITEM') {
                            return $query->whereRaw('UPPER(reason) LIKE ?', ['%VOID ORDER%']);
                        }

                        return $query->when(filled($reason), fn (Builder $query) => $query->where('reason', $reason));
                    }),

                SelectFilter::make('pos_device')
                    ->native(false)
                    ->label('POS Device')
                    ->options(fn (): array => self::posDeviceOptions())
                    ->query(function (Builder $query, array $data): Builder {
                        $device = $data['value'] ?? null;

                        return $query->when(
                            filled($device),
                            fn (Builder $query) => $query->where('reason', 'like', '% from POS device '.$device),
                        );
                    }),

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

    private static function reasonOptions(string|int|null $type): array
    {
        return InventoryTransaction::query()
            ->when(filled($type), fn (Builder $query) => $query->where('type', (string) $type))
            ->whereNotNull('reason')
            ->where('reason', '!=', '')
            ->distinct()
            ->orderBy('reason')
            ->pluck('reason')
            ->mapWithKeys(function (string $reason): array {
                $label = self::reasonLabel($reason);

                return $label === 'RETURNED ITEM' ? [$label => 'Returned Item'] : [$reason => $label];
            })
            ->all();
    }

    private static function posDeviceOptions(): array
    {
        return InventoryTransaction::query()
            ->where('reason', 'like', '% from POS device %')
            ->pluck('reason')
            ->map(fn (string $reason): string => Str::after($reason, ' from POS device '))
            ->filter()
            ->unique()
            ->sort()
            ->mapWithKeys(fn (string $device): array => [$device => $device])
            ->all();
    }

    public static function reasonLabel(?string $reason): ?string
    {
        if ($reason !== null && str_contains(strtoupper($reason), 'VOID ORDER')) {
            return 'RETURNED ITEM';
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

    public static function getPages(): array
    {
        return [
            'index' => ListInventoryTransactions::route('/'),
        ];
    }
}
