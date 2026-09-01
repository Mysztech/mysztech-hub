<?php

namespace App\Observers;

use App\Jobs\DeliverReceiptCreatedWebhook;
use App\Models\Receipt;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ReceiptWebhookObserver implements ShouldHandleEventsAfterCommit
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

        DeliverReceiptCreatedWebhook::dispatch(
            (string) $receipt->getKey(),
            (string) Str::uuid(),
        )->onQueue(config('services.receipt_webhook.queue', 'default'));
    }
}
