<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\Outlet;
use App\Models\PurchaseOrder;
use App\Models\Staff;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PurchaseOrderService
{
    public function create(Staff $staff, array $attributes): PurchaseOrder
    {
        Validator::make($attributes, [
            'outlet_id' => ['required', 'string'],
            'supplier_id' => ['required', 'string'],
            'expected_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ])->validate();

        return DB::transaction(function () use ($staff, $attributes) {
            $outlet = Outlet::withoutGlobalScopes()->lockForUpdate()->findOrFail($attributes['outlet_id']);

            if ($staff->company_id !== $outlet->company_id || ! $staff->outlets()->whereKey($outlet->id)->exists()) {
                throw ValidationException::withMessages(['outlet_id' => 'You do not have access to this outlet.']);
            }

            if (! $outlet->suppliers()->whereKey($attributes['supplier_id'])->exists()) {
                throw ValidationException::withMessages(['supplier_id' => 'The selected supplier is not available at this outlet.']);
            }

            $number = $this->nextNumber($outlet->id);

            return PurchaseOrder::create([
                'company_id' => $staff->company_id,
                'outlet_id' => $outlet->id,
                'supplier_id' => $attributes['supplier_id'],
                'number' => $number,
                'status' => PurchaseOrder::DRAFT,
                'expected_at' => $attributes['expected_at'] ?? null,
                'notes' => $attributes['notes'] ?? null,
                'created_by_id' => $staff->id,
            ]);
        });
    }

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

    private function nextNumber(string $outletId): string
    {
        $lastSequence = PurchaseOrder::withoutGlobalScopes()
            ->where('outlet_id', $outletId)
            ->pluck('number')
            ->map(function (string $number): int {
                preg_match('/^PO-(\d+)$/', $number, $matches);

                return isset($matches[1]) ? (int) $matches[1] : 0;
            })
            ->max() ?? 0;

        return sprintf('PO-%04d', $lastSequence + 1);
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
