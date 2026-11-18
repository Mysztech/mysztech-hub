<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\Outlet;
use App\Models\PurchaseOrder;
use App\Models\Staff;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseOrderService
{
    public function issue(PurchaseOrder $purchaseOrder, Staff $staff): PurchaseOrder
    {
        return DB::transaction(function () use ($purchaseOrder, $staff) {
            $order = PurchaseOrder::withoutGlobalScopes()->with('items')->lockForUpdate()->findOrFail($purchaseOrder->id);
            $this->assertStaffCanAccess($order, $staff);

            if ($order->status !== PurchaseOrder::DRAFT) {
                throw ValidationException::withMessages(['status' => 'Only draft purchase orders can be issued.']);
            }

            if ($order->items->isEmpty()) {
                throw ValidationException::withMessages(['items' => 'Add at least one item before issuing this purchase order.']);
            }

            $this->assertOrderReferencesAreValid($order);

            $order->update([
                'status' => PurchaseOrder::ISSUED,
                'issued_by_id' => $staff->id,
                'issued_at' => now(),
            ]);

            return $order;
        });
    }

    public function cancel(PurchaseOrder $purchaseOrder, Staff $staff, string $reason): PurchaseOrder
    {
        return DB::transaction(function () use ($purchaseOrder, $staff, $reason) {
            $order = PurchaseOrder::withoutGlobalScopes()->lockForUpdate()->findOrFail($purchaseOrder->id);
            $this->assertStaffCanAccess($order, $staff);

            if (in_array($order->status, [PurchaseOrder::COMPLETED, PurchaseOrder::CANCELLED], true)) {
                throw ValidationException::withMessages(['status' => 'Completed or cancelled purchase orders cannot be cancelled.']);
            }

            $order->update([
                'status' => PurchaseOrder::CANCELLED,
                'cancelled_by_id' => $staff->id,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            return $order;
        });
    }

    private function assertStaffCanAccess(PurchaseOrder $order, Staff $staff): void
    {
        if ($staff->company_id !== $order->company_id || ! $staff->outlets()->whereKey($order->outlet_id)->exists()) {
            throw ValidationException::withMessages(['outlet_id' => 'You do not have access to this outlet.']);
        }
    }

    private function assertOrderReferencesAreValid(PurchaseOrder $order): void
    {
        $validSupplier = Outlet::withoutGlobalScopes()->whereKey($order->outlet_id)
            ->whereHas('suppliers', fn ($query) => $query->whereKey($order->supplier_id))
            ->exists();

        if (! $validSupplier) {
            throw ValidationException::withMessages(['supplier_id' => 'The selected supplier is not available at this outlet.']);
        }

        $invalidInventory = $order->items()->whereDoesntHave('inventory.outlets', fn ($query) => $query->whereKey($order->outlet_id))->exists();
        if ($invalidInventory) {
            throw ValidationException::withMessages(['items' => 'Every purchase-order item must be available at the selected outlet.']);
        }

        foreach ($order->items as $item) {
            $item->update(['name' => Inventory::withoutGlobalScopes()->findOrFail($item->inventory_id)->name]);
        }
    }
}
