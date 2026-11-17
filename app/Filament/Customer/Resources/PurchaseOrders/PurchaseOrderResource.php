<?php

namespace App\Filament\Customer\Resources\PurchaseOrders;

use App\Filament\Customer\Resources\PurchaseOrders\Pages\CreatePurchaseOrder;
use App\Filament\Customer\Resources\PurchaseOrders\Pages\EditPurchaseOrder;
use App\Filament\Customer\Resources\PurchaseOrders\Pages\ListPurchaseOrders;
use App\Models\Inventory;
use App\Models\Outlet;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\PurchaseOrderService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Throwable;

class PurchaseOrderResource extends Resource
{
    protected static ?string $model = PurchaseOrder::class;
    protected static string|\UnitEnum|null $navigationGroup = 'Inventory';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        $isDraft = fn (?PurchaseOrder $record): bool => ! $record || $record->status === PurchaseOrder::DRAFT;

        return $schema->components([
            Section::make('Purchase order')->columnSpanFull()->schema([
                TextInput::make('number')->required()->maxLength(50)->disabled(fn (?PurchaseOrder $record) => ! $isDraft($record)),
                Select::make('outlet_id')
                    ->label('Outlet')
                    ->options(fn () => Auth::user()?->staff?->outlets()->pluck('name', 'outlets.id')->all() ?? [])
                    ->live()
                    ->required()
                    ->disabled(fn (?PurchaseOrder $record) => ! $isDraft($record)),
                Select::make('supplier_id')
                    ->label('Supplier')
                    ->options(fn ($get) => $get('outlet_id')
                        ? Supplier::query()->whereHas('outlets', fn ($query) => $query->whereKey($get('outlet_id')))->pluck('name', 'id')->all()
                        : [])
                    ->searchable()
                    ->required()
                    ->disabled(fn (?PurchaseOrder $record) => ! $isDraft($record)),
                DatePicker::make('expected_at')->label('Expected date')->disabled(fn (?PurchaseOrder $record) => ! $isDraft($record)),
                Textarea::make('notes')->columnSpanFull()->disabled(fn (?PurchaseOrder $record) => ! $isDraft($record)),
            ])->columns(1),
            Section::make('Items')->columnSpanFull()->schema([
                CheckboxList::make('selected_inventory_ids')
                    ->label('Choose inventory items')
                    ->helperText('Search or select all items, then enter the quantity and cost for each one below.')
                    ->options(fn (Get $get): array => $get('outlet_id')
                        ? Inventory::query()->whereHas('outlets', fn ($query) => $query->whereKey($get('outlet_id')))->orderBy('name')->pluck('name', 'id')->all()
                        : [])
                    ->searchable()
                    ->bulkToggleable()
                    ->columns(1)
                    ->live()
                    ->dehydrated(false)
                    ->disabled(fn (?PurchaseOrder $record) => ! $isDraft($record))
                    ->afterStateUpdated(function (Set $set, Get $get, ?array $state): void {
                        $inventoryNames = Inventory::query()
                            ->whereKey($state ?? [])
                            ->pluck('name', 'id')
                            ->all();

                        $set('items', self::itemRowsFromSelection($state ?? [], $inventoryNames, $get('items') ?? []));
                    }),
                Repeater::make('items')
                    ->relationship()
                    ->addable(false)
                    ->deletable(false)
                    ->table([
                        TableColumn::make('name')->label('Inventory item'),
                        TableColumn::make('ordered_quantity')->label('Order qty')->markAsRequired(),
                        TableColumn::make('unit_cost')->label('Cost'),
                    ])
                    ->compact()
                    ->schema([
                        Hidden::make('inventory_id'),
                        TextInput::make('name')->label('Inventory item')->disabled()->dehydrated()->required(),
                        TextInput::make('ordered_quantity')->numeric()->minValue(0.001)->required(),
                        TextInput::make('unit_cost')->numeric()->minValue(0)->prefix('RM')->placeholder('Optional'),
                    ])
                    ->minItems(1)
                    ->disabled(fn (?PurchaseOrder $record) => ! $isDraft($record)),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('number')->searchable()->sortable(),
                TextColumn::make('supplier.name')->label('Supplier')->searchable(),
                TextColumn::make('outlet.name')->label('Outlet')->searchable(),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    PurchaseOrder::COMPLETED => 'success', PurchaseOrder::CANCELLED => 'danger', PurchaseOrder::PARTIALLY_RECEIVED => 'warning', default => 'gray',
                }),
                TextColumn::make('expected_at')->label('Expected')->date()->sortable(),
                TextColumn::make('created_at')->label('Created')->date()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(PurchaseOrder::statuses()),
                SelectFilter::make('outlet_id')->relationship('outlet', 'name')->label('Outlet'),
                SelectFilter::make('supplier_id')->relationship('supplier', 'name')->label('Supplier'),
            ])
            ->recordActions([
                EditAction::make()->visible(fn (PurchaseOrder $record) => $record->status === PurchaseOrder::DRAFT),
                Action::make('issue')
                    ->visible(fn (PurchaseOrder $record) => $record->status === PurchaseOrder::DRAFT)
                    ->requiresConfirmation()
                    ->action(fn (PurchaseOrder $record) => self::run($record, fn () => app(PurchaseOrderService::class)->issue($record, Auth::user()->staff), 'Purchase order issued.')),
                Action::make('receive')
                    ->visible(fn (PurchaseOrder $record) => in_array($record->status, [PurchaseOrder::ISSUED, PurchaseOrder::PARTIALLY_RECEIVED], true))
                    ->fillForm(fn (PurchaseOrder $record) => [
                        'submission_token' => (string) Str::uuid(),
                        'lines' => $record->items()->get()->map(fn ($item) => ['purchase_order_item_id' => $item->id, 'name' => $item->name, 'received_quantity' => null])->all(),
                    ])
                    ->schema([
                        Hidden::make('submission_token'),
                        Textarea::make('notes')->columnSpanFull(),
                        Repeater::make('lines')->addable(false)->deletable(false)->reorderable(false)->schema([
                            Hidden::make('purchase_order_item_id'),
                            TextInput::make('name')->disabled()->dehydrated(false),
                            TextInput::make('received_quantity')->label('Received quantity')->numeric()->minValue(0),
                        ])->columns(2),
                    ])
                    ->action(fn (array $data, PurchaseOrder $record) => self::run($record, fn () => app(PurchaseOrderService::class)->receive($record, Auth::user()->staff, $data['lines'] ?? [], $data['submission_token'], $data['notes'] ?? null), 'Stock received.')),
                Action::make('cancel')
                    ->visible(fn (PurchaseOrder $record) => ! in_array($record->status, [PurchaseOrder::COMPLETED, PurchaseOrder::CANCELLED], true))
                    ->requiresConfirmation()
                    ->schema([Textarea::make('reason')->required()->maxLength(1000)])
                    ->action(fn (array $data, PurchaseOrder $record) => self::run($record, fn () => app(PurchaseOrderService::class)->cancel($record, Auth::user()->staff, $data['reason']), 'Purchase order cancelled.')),
            ]);
    }

    private static function run(PurchaseOrder $record, callable $operation, string $success): void
    {
        try {
            $operation();
            Notification::make()->title($success)->success()->send();
        } catch (Throwable $exception) {
            report($exception);
            Notification::make()->title('Purchase order action failed')->body($exception->getMessage())->danger()->send();
        }
    }

    public static function itemRowsFromSelection(array $inventoryIds, array $inventoryNames, array $currentItems): array
    {
        $currentItems = collect($currentItems)->keyBy(fn (array $item): string => (string) ($item['inventory_id'] ?? ''));

        return collect($inventoryIds)
            ->map(fn ($inventoryId): string => (string) $inventoryId)
            ->filter(fn (string $inventoryId): bool => array_key_exists($inventoryId, $inventoryNames))
            ->map(function (string $inventoryId) use ($currentItems, $inventoryNames): array {
                return [
                    ...($currentItems->get($inventoryId) ?? []),
                    'inventory_id' => $inventoryId,
                    'name' => $inventoryNames[$inventoryId],
                ];
            })
            ->values()
            ->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPurchaseOrders::route('/'),
            'create' => CreatePurchaseOrder::route('/create'),
            'edit' => EditPurchaseOrder::route('/{record}/edit'),
        ];
    }
}
