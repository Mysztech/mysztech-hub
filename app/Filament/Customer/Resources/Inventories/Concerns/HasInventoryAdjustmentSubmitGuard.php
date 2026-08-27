<?php

namespace App\Filament\Customer\Resources\Inventories\Concerns;

trait HasInventoryAdjustmentSubmitGuard
{
    /**
     * Prevent an adjustment from being submitted while the server-side
     * afterStateUpdated calculation is catching up with the entered quantity.
     */
    protected static function quantityAfterAdjustmentIsPendingExpression(): string
    {
        return <<<'JS'
isProcessing || (() => {
    const data = $wire.$get('mountedActions.0.data') ?? {};
    const currentQuantity = Number(data.quantity ?? 0);
    const countedQuantity = Number(data.counted_quantity ?? 0);
    const stockAfter = Number(data.stock_after ?? 0);

    const expectedStockAfter = Number(data.type) === 1
        ? currentQuantity + countedQuantity
        : Number(data.type) === 2
            ? currentQuantity - countedQuantity
            : countedQuantity;

    return Math.abs(stockAfter - expectedStockAfter) > 0.0001;
})()
JS;
    }
}
