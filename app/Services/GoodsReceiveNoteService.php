<?php

namespace App\Services;

use App\Enums\TransactionTypeEnum;
use App\Models\Inventory;
use App\Models\Outlet;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseOrderReceipt;
use App\Models\PurchaseOrderReceiptItem;
use App\Models\Staff;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class GoodsReceiveNoteService
{
    public function receive(
        ?PurchaseOrder $purchaseOrder,
        Staff $staff,
        array $lines,
        string $submissionToken,
        ?string $notes = null,
        ?string $outletId = null,
        ?string $supplierId = null,
    ): PurchaseOrderReceipt {
        Validator::make(['submission_token' => $submissionToken], ['submission_token' => ['required', 'uuid']])->validate();

        if (! $purchaseOrder && ! $outletId) {
            throw ValidationException::withMessages(['outlet_id' => 'Select an outlet for a direct receipt.']);
        }

        return DB::transaction(function () use ($purchaseOrder, $staff, $lines, $submissionToken, $notes, $outletId, $supplierId) {
            $order = $purchaseOrder
                ? PurchaseOrder::withoutGlobalScopes()->lockForUpdate()->findOrFail($purchaseOrder->id)
                : null;
            $outlet = Outlet::withoutGlobalScopes()->lockForUpdate()->findOrFail($order?->outlet_id ?? $outletId);
            $this->assertStaffCanAccess($outlet, $staff);

            $supplierId = $order?->supplier_id ?? $supplierId;
            $this->assertSupplierIsAvailable($outlet, $supplierId);

            $existing = PurchaseOrderReceipt::withoutGlobalScopes()->where('submission_token', $submissionToken)->first();
            if ($existing) {
                if ($existing->purchase_order_id !== $order?->id || ($existing->outlet_id && $existing->outlet_id !== $outlet->id)) {
                    throw ValidationException::withMessages(['submission_token' => 'This receipt submission is already in use.']);
                }

                return $existing;
            }

            if ($order && ! in_array($order->status, [PurchaseOrder::ISSUED, PurchaseOrder::PARTIALLY_RECEIVED], true)) {
                throw ValidationException::withMessages(['status' => 'Only issued purchase orders can receive stock.']);
            }

            $lineId = $order ? 'purchase_order_item_id' : 'inventory_id';
            Validator::make(['lines' => $lines], [
                'lines' => ['required', 'array'],
                "lines.*.{$lineId}" => ['nullable', 'string'],
                'lines.*.received_quantity' => ['nullable', 'numeric', 'min:0'],
                'lines.*.unit_cost' => ['nullable', 'numeric', 'min:0'],
            ])->validate();

            $requested = collect($lines)
                ->map(fn (array $line) => [
                    'id' => $line[$lineId] ?? null,
                    'quantity' => (float) ($line['received_quantity'] ?? 0),
                    'unit_cost' => filled($line['unit_cost'] ?? null) ? (float) $line['unit_cost'] : null,
                ])
                ->filter(fn (array $line) => $line['quantity'] > 0)
                ->values();

            if ($requested->isEmpty() || $requested->contains(fn (array $line) => ! $line['id'])) {
                throw ValidationException::withMessages(['lines' => 'Enter a received quantity for at least one item.']);
            }

            if ($requested->pluck('id')->duplicates()->isNotEmpty()) {
                throw ValidationException::withMessages(['lines' => 'Each inventory item can only be received once per submission.']);
            }

            $items = $order
                ? PurchaseOrderItem::where('purchase_order_id', $order->id)->whereIn('id', $requested->pluck('id'))->lockForUpdate()->get()->keyBy('id')
                : Inventory::withoutGlobalScopes()->where('company_id', $outlet->company_id)->whereIn('id', $requested->pluck('id'))->lockForUpdate()->get()->keyBy('id');

            if ($items->count() !== $requested->count()) {
                throw ValidationException::withMessages(['lines' => $order ? 'One or more receipt items do not belong to this purchase order.' : 'One or more inventory items are not available.']);
            }

            $receipt = PurchaseOrderReceipt::create([
                'purchase_order_id' => $order?->id,
                'company_id' => $outlet->company_id,
                'outlet_id' => $outlet->id,
                'supplier_id' => $supplierId,
                'submission_token' => $submissionToken,
                'received_by_id' => $staff->id,
                'received_at' => now(),
                'notes' => $notes,
            ]);

            foreach ($requested->sortBy('id') as $line) {
                $item = $items->get($line['id']);
                $inventory = $order ? Inventory::withoutGlobalScopes()->lockForUpdate()->findOrFail($item->inventory_id) : $item;

                if ($order) {
                    $alreadyReceived = (float) PurchaseOrderReceiptItem::where('purchase_order_item_id', $item->id)->sum('received_quantity');

                    if ($alreadyReceived + $line['quantity'] > (float) $item->ordered_quantity + 0.00001) {
                        throw ValidationException::withMessages(['lines' => "Received quantity for {$item->name} exceeds the outstanding quantity."]);
                    }
                }

                $pivot = DB::table('inventory_outlet')
                    ->where('inventory_id', $inventory->id)
                    ->where('outlet_id', $outlet->id)
                    ->lockForUpdate()
                    ->first();

                if (! $pivot) {
                    throw ValidationException::withMessages(['lines' => "{$inventory->name} is not available at this outlet."]);
                }

                $unitCost = $order ? $item->unit_cost : $line['unit_cost'];
                $transaction = $inventory->transactions()->create([
                    'company_id' => $outlet->company_id,
                    'outlet_id' => $outlet->id,
                    'type' => TransactionTypeEnum::In(),
                    'reason' => 'Receiving Item',
                    'quantity' => $pivot->current_quantity,
                    'counted_quantity' => $line['quantity'],
                    'difference_quantity' => $line['quantity'],
                    'unit_cost' => $unitCost,
                    'total_cost' => $unitCost === null ? null : $line['quantity'] * (float) $unitCost,
                    'supplier_id' => $supplierId,
                    'performed_by_id' => $staff->id,
                    'performed_at' => now(),
                    'notes' => $notes,
                ]);

                $receipt->items()->create([
                    'purchase_order_item_id' => $order ? $item->id : null,
                    'inventory_id' => $inventory->id,
                    'received_quantity' => $line['quantity'],
                    'inventory_transaction_id' => $transaction->id,
                ]);
            }

            if ($order) {
                $isComplete = ! PurchaseOrderItem::where('purchase_order_id', $order->id)
                    ->get()
                    ->contains(function (PurchaseOrderItem $item): bool {
                        return (float) $item->receiptItems()->sum('received_quantity') + 0.00001 < (float) $item->ordered_quantity;
                    });

                $order->update(['status' => $isComplete ? PurchaseOrder::COMPLETED : PurchaseOrder::PARTIALLY_RECEIVED]);
            }

            return $receipt;
        });
    }

    private function assertStaffCanAccess(Outlet $outlet, Staff $staff): void
    {
        if ($staff->company_id !== $outlet->company_id || ! $staff->outlets()->whereKey($outlet->id)->exists()) {
            throw ValidationException::withMessages(['outlet_id' => 'You do not have access to this outlet.']);
        }
    }

    private function assertSupplierIsAvailable(Outlet $outlet, ?string $supplierId): void
    {
        if ($supplierId && ! $outlet->suppliers()->whereKey($supplierId)->exists()) {
            throw ValidationException::withMessages(['supplier_id' => 'The selected supplier is not available at this outlet.']);
        }
    }
}
