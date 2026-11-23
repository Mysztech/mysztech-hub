<?php

use App\Filament\Customer\Resources\GoodsReceiveNotes\GoodsReceiveNoteResource;

it('maps searchable receipt rows to purchase-order items', function () {
    expect(GoodsReceiveNoteResource::linesForReceipt([
        ['item_id' => 'flour', 'received_quantity' => '2'],
    ], true))->toBe([
        ['item_id' => 'flour', 'received_quantity' => '2', 'purchase_order_item_id' => 'flour'],
    ]);
});

it('maps searchable receipt rows to inventory items for direct receipts', function () {
    expect(GoodsReceiveNoteResource::linesForReceipt([
        ['item_id' => 'sugar', 'received_quantity' => '3'],
    ], false))->toBe([
        ['item_id' => 'sugar', 'received_quantity' => '3', 'inventory_id' => 'sugar'],
    ]);
});

it('has a dedicated details page', function () {
    expect(GoodsReceiveNoteResource::getPages())->toHaveKey('view');
});
