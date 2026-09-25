<?php

namespace App\Observers;

use App\Models\Receipt;
use App\Services\Webhooks\ReceiptWebhookDispatcher;
use Illuminate\Support\Facades\Log;

class ReceiptWebhookObserver
{
    /**
     * Queue a receipt-created notification only once the transaction that saved
     * the receipt and its line items has committed successfully.
     */
    public function created(Receipt $receipt): void
    {
        if (! config('services.receipt_webhook.enabled')) {
            return;
        }

        $url = config('services.receipt_webhook.url');
        $secret = config('services.receipt_webhook.secret');

        if (blank($url) || blank($secret)) {
            Log::warning('Receipt webhook is enabled but not configured.', [
                'receipt_id' => $receipt->getKey(),
            ]);

            return;
        }

        ReceiptWebhookDispatcher::queue($receipt, $this->eventForCreatedReceipt($receipt));
    }

    /**
     * Dispatch meaningful lifecycle changes, not timestamp-only touches.
     */
    public function updated(Receipt $receipt): void
    {
        if (! config('services.receipt_webhook.enabled')) {
            return;
        }

        $changes = array_diff(array_keys($receipt->getChanges()), [$receipt->getUpdatedAtColumn()]);

        if ($changes === []) {
            return;
        }

        $event = $receipt->wasChanged('receipt_status')
            ? $this->eventForUpdatedStatus($receipt)
            : 'receipt.updated';

        ReceiptWebhookDispatcher::queue($receipt, $event);
    }

    private function eventForCreatedReceipt(Receipt $receipt): string
    {
        return match ((string) $receipt->receipt_status) {
            '2' => 'receipt.refunded',
            '3' => 'receipt.cancelled',
            default => 'receipt.created',
        };
    }

    private function eventForUpdatedStatus(Receipt $receipt): string
    {
        return match ((string) $receipt->receipt_status) {
            '2' => 'receipt.refunded',
            '3' => 'receipt.cancelled',
            default => 'receipt.updated',
        };
    }
}
