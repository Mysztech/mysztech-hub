<?php

use App\Filament\Customer\Resources\GoodsReceiveNotes\GoodsReceiveNoteResource;

it('keeps only the barcode-searchable purchase-order items selected for receipt', function () {
    $rows = GoodsReceiveNoteResource::receiptRowsFromSelection([
        ['id' => 'flour', 'name' => 'Flour', 'label' => 'Flour (955123)'],
        ['id' => 'sugar', 'name' => 'Sugar', 'label' => 'Sugar (955456)'],
    ], ['sugar']);

    expect($rows)->toBe([
        ['purchase_order_item_id' => 'sugar', 'name' => 'Sugar', 'received_quantity' => null],
    ]);
});
