<?php

namespace App\Observers;

use App\Models\ReceiptItem;
use App\Services\Webhooks\ReceiptWebhookDispatcher;

class ReceiptItemWebhookObserver
{
    /**
     * Notify the receiver about a partial refund or any other persisted item
     * change using a complete, freshly loaded receipt snapshot.
     */
    public function updated(ReceiptItem $receiptItem): void
    {
        if (! config('services.receipt_webhook.enabled') || ! $receiptItem->receipt_id) {
            return;
        }

        $changes = array_diff(array_keys($receiptItem->getChanges()), [$receiptItem->getUpdatedAtColumn()]);

        if ($changes === []) {
            return;
        }

        $becameRefunded = $receiptItem->wasChanged('is_refunded')
            && ! (bool) $receiptItem->getRawOriginal('is_refunded')
            && (bool) $receiptItem->is_refunded;
        $refundAmountIncreased = $receiptItem->wasChanged('total_refunded')
            && (float) $receiptItem->total_refunded > (float) $receiptItem->getRawOriginal('total_refunded');

        $event = $becameRefunded || $refundAmountIncreased
            ? 'receipt.item_refunded'
            : 'receipt.updated';

        ReceiptWebhookDispatcher::queueByReceiptId(
            (string) $receiptItem->receipt_id,
            $event,
            [(string) $receiptItem->getKey()],
            $receiptItem->getConnection(),
        );
    }
}
