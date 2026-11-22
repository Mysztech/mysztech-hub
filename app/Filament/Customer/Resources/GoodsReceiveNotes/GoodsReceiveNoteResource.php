<?php

namespace App\Filament\Customer\Resources\GoodsReceiveNotes;

use App\Filament\Customer\Resources\GoodsReceiveNotes\Pages\CreateGoodsReceiveNote;
use App\Filament\Customer\Resources\GoodsReceiveNotes\Pages\ListGoodsReceiveNotes;
use App\Filament\Customer\Resources\GoodsReceiveNotes\Pages\ViewGoodsReceiveNote;
use App\Models\Inventory;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderReceipt;
use App\Models\Supplier;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class GoodsReceiveNoteResource extends Resource
{
    protected static ?string $model = PurchaseOrderReceipt::class;
    protected static string|\UnitEnum|null $navigationGroup = 'Inventory';
    protected static ?string $navigationLabel = 'Goods Receive Notes';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-down-tray';
    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Goods receive note')->columnSpanFull()->schema([
                Select::make('outlet_id')
                    ->label('Outlet')
                    ->options(fn (): array => Auth::user()?->staff?->outlets()->pluck('name', 'outlets.id')->all() ?? [])
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (Set $set): void {
                        $set('purchase_order_id', null);
                        $set('supplier_id', null);
                        $set('selected_purchase_order_item_ids', []);
                        $set('selected_inventory_ids', []);
                        $set('lines', []);
                    }),
                Select::make('purchase_order_id')
                    ->label('Purchase order (optional)')
                    ->helperText('Leave blank to receive stock without a purchase order.')
                    ->options(fn (Get $get): array => self::receivablePurchaseOrders($get('outlet_id')))
                    ->searchable()
                    ->disabled(fn (Get $get): bool => ! filled($get('outlet_id')))
                    ->live()
                    ->afterStateUpdated(function (Set $set, ?string $state): void {
                        $items = self::outstandingPurchaseOrderItems($state);
                        $selectedItemIds = collect($items)->pluck('id')->all();

                        $set('selected_purchase_order_item_ids', $selectedItemIds);
                        $set('selected_inventory_ids', []);
                        $set('lines', self::receiptRowsFromSelection($items, $selectedItemIds));
                    }),
                Select::make('supplier_id')
                    ->label('Supplier')
                    ->options(fn (Get $get): array => $get('outlet_id')
                        ? Supplier::query()->whereHas('outlets', fn ($query) => $query->whereKey($get('outlet_id')))->pluck('name', 'id')->all()
                        : [])
                    ->searchable()
                    ->visible(fn (Get $get): bool => ! filled($get('purchase_order_id'))),
                Hidden::make('submission_token')->default(fn (): string => (string) Str::uuid()),
                Textarea::make('notes')->columnSpanFull(),
            ])->columns(1),
            Section::make('Received items')->columnSpanFull()->schema([
                CheckboxList::make('selected_purchase_order_item_ids')
                    ->label('Choose purchase-order items')
                    ->helperText('Search by item name or barcode.')
                    ->options(fn (Get $get): array => collect(self::outstandingPurchaseOrderItems($get('purchase_order_id')))
                        ->mapWithKeys(fn (array $item): array => [$item['id'] => $item['label']])
                        ->all())
                    ->searchable()
                    ->bulkToggleable()
                    ->columns(1)
                    ->live()
                    ->visible(fn (Get $get): bool => filled($get('purchase_order_id')))
                    ->dehydrated(false)
                    ->afterStateUpdated(fn (Set $set, Get $get, ?array $state) => $set(
                        'lines',
                        self::receiptRowsFromSelection(self::outstandingPurchaseOrderItems($get('purchase_order_id')), $state ?? []),
                    )),
                CheckboxList::make('selected_inventory_ids')
                    ->label('Choose inventory items')
                    ->helperText('Search by item name or barcode.')
                    ->options(fn (Get $get): array => collect(self::standaloneReceiptItems($get('outlet_id')))
                        ->mapWithKeys(fn (array $item): array => [$item['id'] => $item['label']])
                        ->all())
                    ->searchable()
                    ->bulkToggleable()
                    ->columns(1)
                    ->live()
                    ->visible(fn (Get $get): bool => ! filled($get('purchase_order_id')))
                    ->dehydrated(false)
                    ->afterStateUpdated(fn (Set $set, Get $get, ?array $state) => $set(
                        'lines',
                        self::receiptRowsFromInventorySelection(self::standaloneReceiptItems($get('outlet_id')), $state ?? [], $get('lines') ?? []),
                    )),
                Repeater::make('lines')
                    ->addable(false)
                    ->deletable(false)
                    ->reorderable(false)
                    ->table([
                        TableColumn::make('Inventory item'),
                        TableColumn::make('Received qty')->markAsRequired(),
                        TableColumn::make('Cost'),
                    ])
                    ->compact()
                    ->minItems(1)
                    ->schema([
                        Hidden::make('purchase_order_item_id'),
                        Hidden::make('inventory_id'),
                        TextInput::make('name')->label('Item')->disabled()->dehydrated(false),
                        TextInput::make('received_quantity')->label('Received quantity')->numeric()->minValue(0.001)->required(),
                        TextInput::make('unit_cost')
                            ->label('Unit cost')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('RM')
                            ->placeholder('Optional')
                            ->disabled(fn (Get $get): bool => filled($get('../../purchase_order_id'))),
                    ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('received_at', 'desc')
            ->columns([
                TextColumn::make('source')->label('Source')->state(fn (PurchaseOrderReceipt $record): string => $record->purchaseOrder?->number ?? 'Direct receipt'),
                TextColumn::make('supplier_name')->label('Supplier')->state(fn (PurchaseOrderReceipt $record): string => $record->supplier?->name ?? $record->purchaseOrder?->supplier?->name ?? '-'),
                TextColumn::make('outlet_name')->label('Outlet')->state(fn (PurchaseOrderReceipt $record): string => $record->outlet?->name ?? $record->purchaseOrder?->outlet?->name ?? '-'),
                TextColumn::make('receivedBy.user.name')->label('Received by')->default('-'),
                TextColumn::make('received_at')->label('Received at')->dateTime()->sortable(),
                TextColumn::make('notes')->limit(50)->toggleable(),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('download')
                    ->label('Download PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn (PurchaseOrderReceipt $record): string => route('goods-receive-notes.download', $record))
                    ->openUrlInNewTab(),
            ]);
    }

    public static function getModelLabel(): string
    {
        return 'Goods Receive Note';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Goods Receive Notes';
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['outlet', 'supplier', 'purchaseOrder.outlet', 'purchaseOrder.supplier']);
        $user = Auth::user();

        if ($user?->isAdmin()) {
            return $query;
        }

        $staff = $user?->staff;
        if (! $staff) {
            return $query->whereRaw('1 = 0');
        }

        $outletIds = $staff->outlets()->pluck('outlets.id');

        return $query->where(function (Builder $query) use ($staff, $outletIds): void {
            $query->where(fn (Builder $query) => $query
                ->where('company_id', $staff->company_id)
                ->whereIn('outlet_id', $outletIds))
                ->orWhere(fn (Builder $query) => $query
                    ->whereNull('outlet_id')
                    ->whereHas('purchaseOrder', fn (Builder $query) => $query
                        ->where('company_id', $staff->company_id)
                        ->whereIn('outlet_id', $outletIds)));
        });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGoodsReceiveNotes::route('/'),
            'create' => CreateGoodsReceiveNote::route('/create'),
            'view' => ViewGoodsReceiveNote::route('/{record}'),
        ];
    }

    private static function receivablePurchaseOrders(?string $outletId): array
    {
        if (! $outletId) {
            return [];
        }

        return self::receivablePurchaseOrdersQuery()
            ->where('outlet_id', $outletId)
            ->with('supplier')
            ->latest('issued_at')
            ->get()
            ->mapWithKeys(fn (PurchaseOrder $order): array => [$order->id => "{$order->number} - {$order->supplier->name}"])
            ->all();
    }

    private static function receivablePurchaseOrdersQuery(): Builder
    {
        $query = PurchaseOrder::query()->whereIn('status', [PurchaseOrder::ISSUED, PurchaseOrder::PARTIALLY_RECEIVED]);
        $user = Auth::user();

        if ($user?->isAdmin()) {
            return $query;
        }

        $staff = $user?->staff;

        return $staff
            ? $query->where('company_id', $staff->company_id)->whereIn('outlet_id', $staff->outlets()->pluck('outlets.id'))
            : $query->whereRaw('1 = 0');
    }

    private static function outstandingPurchaseOrderItems(?string $purchaseOrderId): array
    {
        if (! $purchaseOrderId) {
            return [];
        }

        $order = self::receivablePurchaseOrdersQuery()
            ->with(['items.inventory', 'items.receiptItems'])
            ->find($purchaseOrderId);

        return $order?->items
            ->filter(fn ($item): bool => (float) $item->receiptItems->sum('received_quantity') + 0.00001 < (float) $item->ordered_quantity)
            ->map(fn ($item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'label' => $item->inventory?->barcode ? "{$item->name} ({$item->inventory->barcode})" : $item->name,
                'unit_cost' => $item->unit_cost,
            ])
            ->values()
            ->all() ?? [];
    }

    private static function standaloneReceiptItems(?string $outletId): array
    {
        if (! $outletId) {
            return [];
        }

        return Inventory::query()
            ->whereHas('outlets', fn ($query) => $query->whereKey($outletId))
            ->orderBy('name')
            ->get(['id', 'name', 'barcode', 'last_cost'])
            ->map(fn (Inventory $inventory): array => [
                'id' => $inventory->id,
                'name' => $inventory->name,
                'label' => $inventory->barcode ? "{$inventory->name} ({$inventory->barcode})" : $inventory->name,
                'unit_cost' => $inventory->last_cost,
            ])
            ->all();
    }

    public static function receiptRowsFromSelection(array $items, array $selectedItemIds): array
    {
        return collect($items)
            ->whereIn('id', $selectedItemIds)
            ->map(fn (array $item): array => [
                'purchase_order_item_id' => $item['id'],
                'name' => $item['name'],
                'received_quantity' => null,
                'unit_cost' => $item['unit_cost'],
            ])
            ->values()
            ->all();
    }

    public static function receiptRowsFromInventorySelection(array $items, array $selectedInventoryIds, array $currentRows): array
    {
        $currentRows = collect($currentRows)->keyBy(fn (array $item): string => (string) ($item['inventory_id'] ?? ''));

        return collect($items)
            ->whereIn('id', $selectedInventoryIds)
            ->map(function (array $item) use ($currentRows): array {
                $currentRow = $currentRows->get($item['id']) ?? [];

                return [
                    ...$currentRow,
                    'inventory_id' => $item['id'],
                    'name' => $item['name'],
                    'unit_cost' => $currentRow['unit_cost'] ?? $item['unit_cost'],
                ];
            })
            ->values()
            ->all();
    }
}
