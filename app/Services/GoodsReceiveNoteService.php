<?php

namespace App\Services;

use App\Enums\TransactionTypeEnum;
use App\Models\Inventory;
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
    public function receive(PurchaseOrder $purchaseOrder, Staff $staff, array $lines, string $submissionToken, ?string $notes = null): PurchaseOrderReceipt
    {
        Validator::make(['submission_token' => $submissionToken], ['submission_token' => ['required', 'uuid']])->validate();

        return DB::transaction(function () use ($purchaseOrder, $staff, $lines, $submissionToken, $notes) {
            $order = PurchaseOrder::withoutGlobalScopes()->lockForUpdate()->findOrFail($purchaseOrder->id);
            $this->assertStaffCanAccess($order, $staff);

            $existing = PurchaseOrderReceipt::withoutGlobalScopes()->where('submission_token', $submissionToken)->first();
            if ($existing) {
                if ($existing->purchase_order_id !== $order->id) {
                    throw ValidationException::withMessages(['submission_token' => 'This receipt submission is already in use.']);
                }

                return $existing;
            }

            if (! in_array($order->status, [PurchaseOrder::ISSUED, PurchaseOrder::PARTIALLY_RECEIVED], true)) {
                throw ValidationException::withMessages(['status' => 'Only issued purchase orders can receive stock.']);
            }

            $requested = collect($lines)
                ->map(fn (array $line) => [
                    'id' => $line['purchase_order_item_id'] ?? null,
                    'quantity' => (float) ($line['received_quantity'] ?? 0),
                ])
                ->filter(fn (array $line) => $line['quantity'] > 0)
                ->values();

            if ($requested->isEmpty() || $requested->contains(fn (array $line) => ! $line['id'])) {
                throw ValidationException::withMessages(['lines' => 'Enter a received quantity for at least one item.']);
            }

            if ($requested->pluck('id')->duplicates()->isNotEmpty()) {
                throw ValidationException::withMessages(['lines' => 'Each purchase-order item can only be received once per submission.']);
            }

            $items = PurchaseOrderItem::where('purchase_order_id', $order->id)
                ->whereIn('id', $requested->pluck('id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($items->count() !== $requested->count()) {
                throw ValidationException::withMessages(['lines' => 'One or more receipt items do not belong to this purchase order.']);
            }

            $receipt = $order->receipts()->create([
                'submission_token' => $submissionToken,
                'received_by_id' => $staff->id,
                'received_at' => now(),
                'notes' => $notes,
            ]);

            foreach ($requested->sortBy('id') as $line) {
                $item = $items->get($line['id']);
                $alreadyReceived = (float) PurchaseOrderReceiptItem::where('purchase_order_item_id', $item->id)->sum('received_quantity');

                if ($line['quantity'] <= 0 || $alreadyReceived + $line['quantity'] > (float) $item->ordered_quantity + 0.00001) {
                    throw ValidationException::withMessages(['lines' => "Received quantity for {$item->name} exceeds the outstanding quantity."]);
                }

                $inventory = Inventory::withoutGlobalScopes()->lockForUpdate()->findOrFail($item->inventory_id);
                $pivot = DB::table('inventory_outlet')
                    ->where('inventory_id', $inventory->id)
                    ->where('outlet_id', $order->outlet_id)
                    ->lockForUpdate()
                    ->first();

                if (! $pivot) {
                    throw ValidationException::withMessages(['lines' => "{$item->name} is not available at this outlet."]);
                }

                $transaction = $inventory->transactions()->create([
                    'company_id' => $order->company_id,
                    'outlet_id' => $order->outlet_id,
                    'type' => TransactionTypeEnum::In(),
                    'reason' => 'Receiving Item',
                    'quantity' => $pivot->current_quantity,
                    'counted_quantity' => $line['quantity'],
                    'difference_quantity' => $line['quantity'],
                    'unit_cost' => $item->unit_cost,
                    'total_cost' => $line['quantity'] * (float) $item->unit_cost,
                    'supplier_id' => $order->supplier_id,
                    'performed_by_id' => $staff->id,
                    'performed_at' => now(),
                    'notes' => $notes,
                ]);

                $receipt->items()->create([
                    'purchase_order_item_id' => $item->id,
                    'received_quantity' => $line['quantity'],
                    'inventory_transaction_id' => $transaction->id,
                ]);
            }

            $isComplete = ! PurchaseOrderItem::where('purchase_order_id', $order->id)
                ->get()
                ->contains(function (PurchaseOrderItem $item): bool {
                    return (float) $item->receiptItems()->sum('received_quantity') + 0.00001 < (float) $item->ordered_quantity;
                });

            $order->update(['status' => $isComplete ? PurchaseOrder::COMPLETED : PurchaseOrder::PARTIALLY_RECEIVED]);

            return $receipt;
        });
    }

    private function assertStaffCanAccess(PurchaseOrder $order, Staff $staff): void
    {
        if ($staff->company_id !== $order->company_id || ! $staff->outlets()->whereKey($order->outlet_id)->exists()) {
            throw ValidationException::withMessages(['outlet_id' => 'You do not have access to this outlet.']);
        }
    }
}
