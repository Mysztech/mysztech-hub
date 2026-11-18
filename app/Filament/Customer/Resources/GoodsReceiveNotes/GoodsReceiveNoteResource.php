<?php

namespace App\Filament\Customer\Resources\GoodsReceiveNotes;

use App\Filament\Customer\Resources\GoodsReceiveNotes\Pages\CreateGoodsReceiveNote;
use App\Filament\Customer\Resources\GoodsReceiveNotes\Pages\ListGoodsReceiveNotes;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderReceipt;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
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
                Select::make('purchase_order_id')
                    ->label('Purchase order')
                    ->options(fn (): array => self::receivablePurchaseOrders())
                    ->searchable()
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (Set $set, ?string $state): void {
                        $order = self::receivablePurchaseOrdersQuery()
                            ->with(['items.receiptItems'])
                            ->find($state);

                        $set('lines', $order?->items
                            ->filter(fn ($item): bool => (float) $item->receiptItems->sum('received_quantity') + 0.00001 < (float) $item->ordered_quantity)
                            ->map(fn ($item): array => [
                                'purchase_order_item_id' => $item->id,
                                'name' => $item->name,
                                'received_quantity' => null,
                            ])
                            ->values()
                            ->all() ?? []);
                    }),
                Hidden::make('submission_token')->default(fn (): string => (string) Str::uuid()),
                Textarea::make('notes')->columnSpanFull(),
            ])->columns(1),
            Section::make('Received items')->columnSpanFull()->schema([
                Repeater::make('lines')
                    ->addable(false)
                    ->deletable(false)
                    ->reorderable(false)
                    ->minItems(1)
                    ->schema([
                        Hidden::make('purchase_order_item_id'),
                        TextInput::make('name')->label('Item')->disabled()->dehydrated(false),
                        TextInput::make('received_quantity')->label('Received quantity')->numeric()->minValue(0),
                    ])
                    ->columns(2),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('received_at', 'desc')
            ->columns([
                TextColumn::make('purchaseOrder.number')->label('Purchase order')->searchable()->sortable(),
                TextColumn::make('purchaseOrder.supplier.name')->label('Supplier')->searchable(),
                TextColumn::make('purchaseOrder.outlet.name')->label('Outlet')->searchable(),
                TextColumn::make('receivedBy.user.name')->label('Received by')->default('—'),
                TextColumn::make('received_at')->label('Received at')->dateTime()->sortable(),
                TextColumn::make('notes')->limit(50)->toggleable(),
            ])
            ->recordActions([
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
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        if ($user?->isAdmin()) {
            return $query;
        }

        $staff = $user?->staff;
        if (! $staff) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('purchaseOrder', fn (Builder $query) => $query
            ->where('company_id', $staff->company_id)
            ->whereIn('outlet_id', $staff->outlets()->pluck('outlets.id')));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGoodsReceiveNotes::route('/'),
            'create' => CreateGoodsReceiveNote::route('/create'),
        ];
    }

    private static function receivablePurchaseOrders(): array
    {
        return self::receivablePurchaseOrdersQuery()
            ->with('supplier')
            ->latest('issued_at')
            ->get()
            ->mapWithKeys(fn (PurchaseOrder $order): array => [$order->id => "{$order->number} — {$order->supplier->name}"])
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
}
