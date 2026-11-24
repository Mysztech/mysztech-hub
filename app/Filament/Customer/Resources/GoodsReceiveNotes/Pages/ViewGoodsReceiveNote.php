<?php

namespace App\Filament\Customer\Resources\GoodsReceiveNotes\Pages;

use App\Enums\ItemSoldByEnum;
use App\Filament\Customer\Resources\GoodsReceiveNotes\GoodsReceiveNoteResource;
use App\Models\PurchaseOrderReceipt;
use App\Models\PurchaseOrderReceiptItem;
use Filament\Actions\Action;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class ViewGoodsReceiveNote extends ViewRecord
{
    protected static string $resource = GoodsReceiveNoteResource::class;

    protected function resolveRecord(int|string $key): Model
    {
        return parent::resolveRecord($key)->load([
            'outlet',
            'supplier',
            'purchaseOrder.outlet',
            'purchaseOrder.supplier',
            'receivedBy.user',
            'items.purchaseOrderItem.inventory.item',
            'items.inventory.item',
            'items.inventoryTransaction',
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download')
                ->label('Download PDF')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn (): string => route('goods-receive-notes.download', $this->getRecord()))
                ->openUrlInNewTab(),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Goods receive note')->columnSpanFull()->schema([
                TextEntry::make('source')
                    ->label('Source')
                    ->state(fn (PurchaseOrderReceipt $record): string => $record->purchaseOrder?->number ?? 'Direct receipt'),
                TextEntry::make('outlet_name')
                    ->label('Outlet')
                    ->state(fn (PurchaseOrderReceipt $record): string => $record->outlet?->name ?? $record->purchaseOrder?->outlet?->name ?? '-'),
                TextEntry::make('supplier_name')
                    ->label('Supplier')
                    ->state(fn (PurchaseOrderReceipt $record): string => $record->supplier?->name ?? $record->purchaseOrder?->supplier?->name ?? '-'),
                TextEntry::make('receivedBy.user.name')->label('Received by')->placeholder('-'),
                TextEntry::make('received_at')->label('Received at')->dateTime(),
                TextEntry::make('notes')->columnSpanFull()->placeholder('-'),
            ])->columns(1),
            Section::make('Received items')->columnSpanFull()->schema([
                RepeatableEntry::make('items')
                    ->table([
                        TableColumn::make('Inventory item'),
                        TableColumn::make('Received qty'),
                        TableColumn::make('Cost'),
                    ])
                    ->schema([
                        TextEntry::make('item_name')->label('Item')->state(
                            fn (PurchaseOrderReceiptItem $record): string => $record->purchaseOrderItem?->name ?? $record->inventory?->name ?? 'Item',
                        ),
                        TextEntry::make('received_quantity')->state(function (PurchaseOrderReceiptItem $record): string {
                            $inventory = $record->purchaseOrderItem?->inventory ?? $record->inventory;

                            return number_format((float) $record->received_quantity, $inventory?->item?->sold_by === ItemSoldByEnum::Item()->value ? 0 : 3);
                        }),
                        TextEntry::make('unit_cost')->label('Unit cost')->state(function (PurchaseOrderReceiptItem $record): string {
                            $unitCost = $record->purchaseOrderItem?->unit_cost ?? $record->inventoryTransaction?->unit_cost;

                            return $unitCost === null ? '-' : 'RM '.number_format((float) $unitCost, 2);
                        }),
                    ]),
            ]),
        ]);
    }
}
