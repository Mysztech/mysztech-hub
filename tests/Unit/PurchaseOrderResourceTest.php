<?php

use App\Filament\Customer\Resources\PurchaseOrders\PurchaseOrderResource;

it('builds purchase-order rows from a bulk inventory selection without losing entered values', function () {
    expect(PurchaseOrderResource::itemRowsFromSelection(
        ['flour', 'sugar'],
        ['flour' => 'Flour', 'sugar' => 'Sugar'],
        [['id' => 'line-1', 'inventory_id' => 'flour', 'name' => 'Old flour name', 'ordered_quantity' => 5, 'unit_cost' => 3.5]],
    ))->toBe([
        ['id' => 'line-1', 'inventory_id' => 'flour', 'name' => 'Flour', 'ordered_quantity' => 5, 'unit_cost' => 3.5],
        ['inventory_id' => 'sugar', 'name' => 'Sugar'],
    ]);
});
