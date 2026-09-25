<?php

namespace App\Services;

use App\Models\CashDrawerLog;
use App\Models\DeletedSaleItem;
use App\Models\Inventory;
use App\Models\InventoryOutlet;
use App\Models\InventoryTransaction;
use App\Models\Outlet;
use App\Models\PrintReceiptCache;
use App\Models\Receipt;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Shift;
use Illuminate\Support\Facades\DB;

class OutletSalesResetService
{
    /**
     * Reasons that indicate a manual/non-sale stock movement, as used by the
     * admin stock adjustment form. Any 'out' transaction with a reason
     * outside this list (including a null reason, which is how the POS app
     * records sale-driven deductions) is treated as sale-caused and reversed.
     */
    private const MANUAL_STOCK_OUT_REASONS = [
        'damage',
        'count',
        'receiving',
        'transfer',
        'other',
    ];

    /**
     * Count what a reset would affect, without deleting or modifying anything.
     * Used to show the admin what they're about to wipe before they confirm.
     *
     * @return array<string, int>
     */
    public function preview(Outlet $outlet): array
    {
        $shiftIds = Shift::withoutGlobalScopes()->where('outlet_id', $outlet->id)->pluck('id');

        return [
            'receipts' => Receipt::withoutGlobalScopes()->where('outlet_id', $outlet->id)->count(),
            'sales' => Sale::withoutGlobalScopes()->where('outlet_id', $outlet->id)->count(),
            'sale_items' => SaleItem::withoutGlobalScopes()
                ->whereIn('sale_id', Sale::withoutGlobalScopes()->where('outlet_id', $outlet->id)->select('id'))
                ->count(),
            'shifts' => $shiftIds->count(),
            'cash_drawer_logs' => CashDrawerLog::withoutGlobalScopes()->whereIn('shift_id', $shiftIds)->count(),
            'print_receipt_cache' => PrintReceiptCache::withoutGlobalScopes()->where('outlet_id', $outlet->id)->count(),
            'deleted_sale_items' => DeletedSaleItem::withoutGlobalScopes()->where('outlet_id', $outlet->id)->count(),
            'inventory_transactions' => $this->saleCausedInventoryTransactionsQuery($outlet)->count(),
        ];
    }

    /**
     * Delete an outlet's sales, receipts, shifts and related cash/print/audit
     * records, then reverse the stock impact of the deleted sales while
     * leaving manual stock movements (receiving, damage, count, transfer,
     * other) untouched.
     *
     * @return array<string, int> counts of what was deleted/adjusted
     */
    public function reset(Outlet $outlet): array
    {
        return DB::transaction(function () use ($outlet) {
            $shiftIds = Shift::withoutGlobalScopes()->where('outlet_id', $outlet->id)->pluck('id');

            $cashDrawerLogsDeleted = CashDrawerLog::withoutGlobalScopes()->whereIn('shift_id', $shiftIds)->delete();
            $printCacheDeleted = PrintReceiptCache::withoutGlobalScopes()->where('outlet_id', $outlet->id)->delete();
            $deletedSaleItemsDeleted = DeletedSaleItem::withoutGlobalScopes()->where('outlet_id', $outlet->id)->delete();

            // Nothing cascades from sales to their items (no foreign key), so
            // the items are deleted with them.
            ['sale_items' => $saleItemsDeleted, 'sales' => $salesDeleted] = Sale::deleteAllForOutlet($outlet->id);
            $receiptsDeleted = Receipt::withoutGlobalScopes()->where('outlet_id', $outlet->id)->delete();
            $shiftsDeleted = Shift::withoutGlobalScopes()->where('outlet_id', $outlet->id)->delete();

            $inventoryTransactionsDeleted = $this->reverseInventoryImpact($outlet);

            return [
                'cash_drawer_logs' => $cashDrawerLogsDeleted,
                'print_receipt_cache' => $printCacheDeleted,
                'deleted_sale_items' => $deletedSaleItemsDeleted,
                'sale_items' => $saleItemsDeleted,
                'sales' => $salesDeleted,
                'receipts' => $receiptsDeleted,
                'shifts' => $shiftsDeleted,
                'inventory_transactions' => $inventoryTransactionsDeleted,
            ];
        });
    }

    /**
     * Delete sale-caused 'out' inventory transactions for the outlet, then
     * resync each affected InventoryOutlet pivot (and its parent Inventory
     * rollup) from the remaining transaction ledger.
     */
    private function reverseInventoryImpact(Outlet $outlet): int
    {
        $query = $this->saleCausedInventoryTransactionsQuery($outlet);

        $affectedInventoryIds = (clone $query)->distinct()->pluck('inventory_id')->filter();

        $deletedCount = $query->delete();

        foreach ($affectedInventoryIds as $inventoryId) {
            $this->resyncInventoryOutlet($inventoryId, $outlet->id);
        }

        return $deletedCount;
    }

    private function saleCausedInventoryTransactionsQuery(Outlet $outlet)
    {
        return InventoryTransaction::withoutGlobalScopes()
            ->where('outlet_id', $outlet->id)
            ->where('type', 'out')
            ->where(function ($q) {
                $q->whereNull('reason')
                    ->orWhereNotIn('reason', self::MANUAL_STOCK_OUT_REASONS);
            });
    }

    private function resyncInventoryOutlet(string $inventoryId, string $outletId): void
    {
        $pivot = InventoryOutlet::withoutGlobalScopes()
            ->where('inventory_id', $inventoryId)
            ->where('outlet_id', $outletId)
            ->first();

        if (! $pivot) {
            return;
        }

        $latestTransaction = InventoryTransaction::withoutGlobalScopes()
            ->where('inventory_id', $inventoryId)
            ->where('outlet_id', $outletId)
            ->whereNotNull('stock_after')
            ->orderByDesc('performed_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();

        $pivot->current_quantity = $latestTransaction?->stock_after ?? 0;
        $pivot->save();
    }
}
