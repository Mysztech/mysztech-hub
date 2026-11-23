<?php

use App\Filament\Customer\Resources\GoodsReceiveNotes\GoodsReceiveNoteResource;

it('keeps only the barcode-searchable purchase-order items selected for receipt', function () {
    $rows = GoodsReceiveNoteResource::receiptRowsFromSelection([
        ['id' => 'flour', 'name' => 'Flour', 'label' => 'Flour (955123)', 'unit_cost' => '3.5'],
        ['id' => 'sugar', 'name' => 'Sugar', 'label' => 'Sugar (955456)', 'unit_cost' => '2.5'],
    ], ['sugar']);

    expect($rows)->toBe([
        ['purchase_order_item_id' => 'sugar', 'name' => 'Sugar', 'received_quantity' => null, 'unit_cost' => '2.5'],
    ]);
});

it('has a dedicated details page', function () {
    expect(GoodsReceiveNoteResource::getPages())->toHaveKey('view');
});

it('keeps unit cost while changing selected direct-receipt items', function () {
    $rows = GoodsReceiveNoteResource::receiptRowsFromInventorySelection([
        ['id' => 'flour', 'name' => 'Flour', 'label' => 'Flour (955123)', 'unit_cost' => '3.5'],
        ['id' => 'sugar', 'name' => 'Sugar', 'label' => 'Sugar (955456)', 'unit_cost' => '2.5'],
    ], ['sugar'], [
        ['inventory_id' => 'sugar', 'name' => 'Sugar', 'received_quantity' => '4', 'unit_cost' => '2.75'],
    ]);

    expect($rows)->toBe([
        ['inventory_id' => 'sugar', 'name' => 'Sugar', 'received_quantity' => '4', 'unit_cost' => '2.75'],
    ]);
});

it('keeps unit cost while changing selected direct-receipt items', function () {
    $rows = GoodsReceiveNoteResource::receiptRowsFromInventorySelection([
        ['id' => 'flour', 'name' => 'Flour', 'label' => 'Flour (955123)', 'unit_cost' => '3.5'],
        ['id' => 'sugar', 'name' => 'Sugar', 'label' => 'Sugar (955456)', 'unit_cost' => '2.5'],
    ], ['sugar'], [
        ['inventory_id' => 'sugar', 'name' => 'Sugar', 'received_quantity' => '4', 'unit_cost' => '2.75'],
    ]);

    expect($rows)->toBe([
        ['inventory_id' => 'sugar', 'name' => 'Sugar', 'received_quantity' => '4', 'unit_cost' => '2.75'],
    ]);
});
