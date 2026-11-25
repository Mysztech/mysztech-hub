<?php

namespace App\Filament\Customer\Resources\GoodsReceiveNotes;

use App\Filament\Customer\Resources\GoodsReceiveNotes\Pages\CreateGoodsReceiveNote;
use App\Filament\Customer\Resources\GoodsReceiveNotes\Pages\ListGoodsReceiveNotes;
use App\Filament\Customer\Resources\GoodsReceiveNotes\Pages\ViewGoodsReceiveNote;
use App\Models\Inventory;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseOrderReceipt;
use App\Models\Supplier;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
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
use Illuminate\Support\Number;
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
                        $set('lines', []);
                    }),
                Select::make('purchase_order_id')
                    ->label('Purchase order (optional)')
                    ->helperText('Leave blank to receive stock without a purchase order.')
                    ->options(fn (Get $get): array => self::receivablePurchaseOrders($get('outlet_id')))
                    ->searchable()
                    ->disabled(fn (Get $get): bool => ! filled($get('outlet_id')))
                    ->live()
                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('lines', self::outstandingPurchaseOrderLines($state))),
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
                Repeater::make('lines')
                    ->addActionLabel('Add item')
                    ->reorderable(false)
                    ->table([
                        TableColumn::make('Inventory item'),
                        TableColumn::make('PO progress'),
                        TableColumn::make('Received qty')->markAsRequired(),
                        TableColumn::make('Cost'),
                    ])
                    ->compact()
                    ->minItems(1)
                    ->schema([
                        Select::make('item_id')
                            ->label('Item')
                            ->searchable()
                            ->searchPrompt('Search by item name, barcode, or SKU.')
                            ->getSearchResultsUsing(fn (Get $get, string $search): array => collect(self::receiptItemChoices(
                                $get('../../purchase_order_id'),
                                $get('../../outlet_id'),
                                $search,
                            ))->mapWithKeys(fn (array $item): array => [$item['id'] => $item['label']])->all())
                            ->getOptionLabelUsing(fn (Get $get, string $value): ?string => self::receiptItemChoices(
                                $get('../../purchase_order_id'),
                                $get('../../outlet_id'),
                                null,
                                $value,
                            )[0]['label'] ?? null)
                            ->live()
                            ->required()
                            ->afterStateUpdated(function (Set $set, Get $get, ?string $state): void {
                                $item = self::receiptItemChoices(
                                    $get('../../purchase_order_id'),
                                    $get('../../outlet_id'),
                                    null,
                                    $state,
                                )[0] ?? null;

                                $set('unit_cost', $item['unit_cost'] ?? null);
                                $set('ordered_quantity', $item['ordered_quantity'] ?? null);
                                $set('previously_received_quantity', $item['previously_received_quantity'] ?? null);
                                $set('remaining_quantity', $item['remaining_quantity'] ?? null);
                            }),
                        Hidden::make('ordered_quantity')->dehydrated(false),
                        Hidden::make('previously_received_quantity')->dehydrated(false),
                        Hidden::make('remaining_quantity')->dehydrated(false),
                        Placeholder::make('po_progress')
                            ->content(function (Get $get): string {
                                if (! filled($get('../../purchase_order_id'))) {
                                    return '-';
                                }

                                $format = fn (?float $quantity): string => rtrim(rtrim(number_format((float) $quantity, 3), '0'), '.');

                                return 'Ordered '.$format((float) $get('ordered_quantity'))
                                    .' · Received '.$format((float) $get('previously_received_quantity'))
                                    .' · Balance '.$format((float) $get('remaining_quantity'));
                            }),
                        TextInput::make('received_quantity')->label('Received quantity')->numeric()->minValue(0.001)->maxValue(fn (Get $get): ?float => filled($get('../../purchase_order_id')) ? (float) $get('remaining_quantity') : null)->required()->live(),
                        TextInput::make('unit_cost')
                            ->label('Unit cost')
                            ->numeric()
                            ->formatStateUsing(fn (?string $state): int|float|null => $state === null ? null : Number::trim((float) $state))
                            ->minValue(0)
                            ->prefix('RM')
                            ->placeholder('Optional')
                            ->live()
                            ->disabled(fn (Get $get): bool => filled($get('../../purchase_order_id'))),
                    ]),
                Placeholder::make('grand_total')
                    ->label('Grand total')
                    ->content(fn (Get $get): string => 'RM '.rtrim(rtrim(number_format(collect($get('lines') ?? [])->sum(
                        fn (array $line): float => (float) ($line['received_quantity'] ?? 0) * (float) ($line['unit_cost'] ?? 0),
                    ), 4), '0'), '.')),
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

    private static function receiptItemChoices(?string $purchaseOrderId, ?string $outletId, ?string $search = null, ?string $itemId = null): array
    {
        if ($purchaseOrderId) {
            if (! self::receivablePurchaseOrdersQuery()->whereKey($purchaseOrderId)->exists()) {
                return [];
            }

            if (! $itemId && ! filled($search)) {
                return [];
            }

            $items = PurchaseOrderItem::query()
                ->where('purchase_order_id', $purchaseOrderId)
                ->with(['inventory', 'receiptItems'])
                ->when($itemId, fn (Builder $query) => $query->whereKey($itemId))
                ->when(! $itemId && filled($search), fn (Builder $query) => $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhereHas('inventory', fn (Builder $query) => $query
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('barcode', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%"));
                }))
                ->when(! $itemId, fn (Builder $query) => $query->limit(50))
                ->get();

            return $items
                ->filter(fn (PurchaseOrderItem $item): bool => (float) $item->receiptItems->sum('received_quantity') + 0.00001 < (float) $item->ordered_quantity)
                ->map(fn (PurchaseOrderItem $item): array => [
                    'id' => $item->id,
                    'label' => $item->inventory?->barcode ? "{$item->name} ({$item->inventory->barcode})" : $item->name,
                    'unit_cost' => $item->unit_cost,
                    'ordered_quantity' => $item->ordered_quantity,
                    'previously_received_quantity' => $item->receiptItems->sum('received_quantity'),
                    'remaining_quantity' => (float) $item->ordered_quantity - (float) $item->receiptItems->sum('received_quantity'),
                ])
                ->values()
                ->all();
        }

        if (! $outletId || (! $itemId && ! filled($search))) {
            return [];
        }

        return Inventory::query()
            ->whereHas('outlets', fn (Builder $query) => $query->whereKey($outletId))
            ->when($itemId, fn (Builder $query) => $query->whereKey($itemId))
            ->when(! $itemId, fn (Builder $query) => $query->where(function (Builder $query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            }))
            ->orderBy('name')
            ->limit(50)
            ->get(['id', 'name', 'barcode', 'last_cost'])
            ->map(fn (Inventory $inventory): array => [
                'id' => $inventory->id,
                'label' => $inventory->barcode ? "{$inventory->name} ({$inventory->barcode})" : $inventory->name,
                'unit_cost' => $inventory->last_cost,
            ])
            ->all();
    }

    private static function outstandingPurchaseOrderLines(?string $purchaseOrderId): array
    {
        if (! $purchaseOrderId || ! self::receivablePurchaseOrdersQuery()->whereKey($purchaseOrderId)->exists()) {
            return [];
        }

        return PurchaseOrderItem::query()
            ->where('purchase_order_id', $purchaseOrderId)
            ->with('receiptItems')
            ->get()
            ->filter(fn (PurchaseOrderItem $item): bool => (float) $item->receiptItems->sum('received_quantity') + 0.00001 < (float) $item->ordered_quantity)
            ->map(fn (PurchaseOrderItem $item): array => [
                'item_id' => $item->id,
                'unit_cost' => $item->unit_cost,
                'ordered_quantity' => $item->ordered_quantity,
                'previously_received_quantity' => $item->receiptItems->sum('received_quantity'),
                'remaining_quantity' => (float) $item->ordered_quantity - (float) $item->receiptItems->sum('received_quantity'),
            ])
            ->values()
            ->all();
    }

    public static function linesForReceipt(array $lines, bool $isPurchaseOrder): array
    {
        return collect($lines)
            ->map(fn (array $line): array => [
                ...$line,
                $isPurchaseOrder ? 'purchase_order_item_id' : 'inventory_id' => $line['item_id'] ?? null,
            ])
            ->all();
    }
}
