<?php

namespace App\Jobs;

use App\Models\Receipt;
use App\Services\Webhooks\ReceiptCreatedWebhookPayload;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class DeliverReceiptCreatedWebhook implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 5;

    public int $timeout = 20;

    /**
     * @param  string  $receiptId  The persisted receipt ULID.
     * @param  string  $eventId  Stable across queue retries for receiver-side idempotency.
     * @param  string  $event  Receipt lifecycle event name.
     * @param  array<int, string>  $affectedReceiptItemIds  Items that caused this event.
     */
    public function __construct(
        public readonly string $receiptId,
        public readonly string $eventId,
        public readonly string $event = 'receipt.created',
        public readonly array $affectedReceiptItemIds = [],
    ) {}

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [60, 300, 1800, 3600];
    }

    public function handle(ReceiptCreatedWebhookPayload $payloadBuilder): void
    {
        if (! config('services.receipt_webhook.enabled')) {
            return;
        }

        $url = $this->configuredUrl();
        $secret = config('services.receipt_webhook.secret');

        if ($url === null || ! is_string($secret) || $secret === '') {
            Log::error('Receipt webhook delivery skipped because its configuration is invalid.', [
                'receipt_id' => $this->receiptId,
                'event_id' => $this->eventId,
            ]);

            return;
        }

        $receipt = Receipt::withoutGlobalScopes()
            ->with(['customer', 'outlet.company', 'receiptItems'])
            ->find($this->receiptId);

        if (! $receipt) {
            Log::warning('Receipt webhook delivery skipped because the receipt no longer exists.', [
                'receipt_id' => $this->receiptId,
                'event_id' => $this->eventId,
            ]);

            return;
        }

        $payload = $payloadBuilder->make(
            $receipt,
            $this->eventId,
            $this->event,
            $this->affectedReceiptItemIds,
        );
        $body = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $timestamp = now('UTC')->toIso8601String();
        $signature = hash_hmac('sha256', $timestamp.'.'.$body, $secret);

        $response = Http::acceptJson()
            ->withHeaders([
                'Content-Type' => 'application/json',
                'User-Agent' => 'MTS-POS-Webhook/1.0',
                'X-MTS-Event' => $this->event,
                'X-MTS-Event-Id' => $this->eventId,
                'X-MTS-Timestamp' => $timestamp,
                'X-MTS-Signature' => 'v1='.$signature,
            ])
            ->connectTimeout((int) config('services.receipt_webhook.connect_timeout', 5))
            ->timeout((int) config('services.receipt_webhook.timeout', 10))
            ->withBody($body, 'application/json')
            ->send('POST', $url);

        if ($response->successful()) {
            Log::info('Receipt webhook delivered.', [
                'receipt_id' => $receipt->getKey(),
                'event_id' => $this->eventId,
                'event' => $this->event,
                'status' => $response->status(),
            ]);

            return;
        }

        Log::warning('Receipt webhook request was not accepted; it will be retried.', [
            'receipt_id' => $receipt->getKey(),
            'event_id' => $this->eventId,
            'event' => $this->event,
            'status' => $response->status(),
        ]);

        throw new RuntimeException("Receipt webhook endpoint returned HTTP {$response->status()}.");
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Receipt webhook delivery failed permanently.', [
            'receipt_id' => $this->receiptId,
            'event_id' => $this->eventId,
            'event' => $this->event,
            'error' => $exception?->getMessage(),
        ]);
    }

    private function configuredUrl(): ?string
    {
        $url = config('services.receipt_webhook.url');

        if (! is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https'
            ? $url
            : null;
    }
}
