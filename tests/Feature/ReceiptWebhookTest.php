<?php

use App\Jobs\DeliverReceiptCreatedWebhook;
use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Services\Webhooks\ReceiptCreatedWebhookPayload;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

beforeEach(function () {
    Schema::dropIfExists('receipt_items');
    Schema::dropIfExists('receipts');
    Schema::dropIfExists('outlets');

    Schema::create('outlets', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('company_id')->nullable();
        $table->string('name')->nullable();
        $table->timestamps();
    });

    Schema::create('receipts', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('show_uuid')->nullable();
        $table->string('outlet_id')->nullable();
        $table->string('shift_id')->nullable();
        $table->string('staff_id')->nullable();
        $table->string('staff_name')->nullable();
        $table->string('ordered_by_staff_id')->nullable();
        $table->string('ordered_by_staff_name')->nullable();
        $table->string('customer_id')->nullable();
        $table->string('customer_name')->nullable();
        $table->decimal('cash', 20, 2)->nullable();
        $table->string('payment_type')->nullable();
        $table->string('order_option')->nullable();
        $table->string('order_option_id')->nullable();
        $table->string('receipt_status');
        $table->decimal('total_discount', 20, 2)->nullable();
        $table->decimal('payable_amount', 20, 2)->nullable();
        $table->decimal('gross_sale', 20, 2)->nullable();
        $table->decimal('net_sale', 20, 2)->nullable();
        $table->decimal('total_taxes', 20, 2)->nullable();
        $table->decimal('total_included_taxes', 20, 2)->nullable();
        $table->decimal('total_cash_rounding', 20, 2)->nullable();
        $table->decimal('adjusted_price', 20, 2)->nullable();
        $table->string('open_order_name')->nullable();
        $table->string('table_name')->nullable();
        $table->string('running_number')->nullable();
        $table->text('remarks')->nullable();
        $table->text('split_amount')->nullable();
        $table->timestamp('order_start_time')->nullable();
        $table->timestamp('order_end_time')->nullable();
        $table->integer('duration')->nullable();
        $table->timestamps();
    });

    Schema::create('receipt_items', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('receipt_id');
        $table->string('item_id')->nullable();
        $table->string('category_id')->nullable();
        $table->string('sku')->nullable();
        $table->string('barcode')->nullable();
        $table->string('name');
        $table->decimal('price', 20, 2);
        $table->decimal('quantity', 20, 3);
        $table->decimal('gross_amount', 20, 2)->nullable();
        $table->decimal('total_discount', 20, 2)->nullable();
        $table->decimal('total_tax', 20, 2)->nullable();
        $table->decimal('net_sale', 20, 2);
        $table->boolean('is_refunded')->default(false);
        $table->decimal('total_refunded', 20, 2)->nullable();
        $table->text('modifiers')->nullable();
        $table->text('variants')->nullable();
        $table->text('discounts')->nullable();
        $table->text('taxes')->nullable();
        $table->string('sold_by')->nullable();
        $table->string('unit')->nullable();
        $table->text('comment')->nullable();
        $table->timestamps();
    });

    config([
        'services.receipt_webhook.enabled' => false,
        'services.receipt_webhook.url' => 'https://receiver.example.test/webhooks/receipts',
        'services.receipt_webhook.secret' => 'test-webhook-secret',
        'services.receipt_webhook.queue' => 'default',
        'services.receipt_webhook.timeout' => 10,
        'services.receipt_webhook.connect_timeout' => 5,
    ]);
});

afterEach(function () {
    Schema::dropIfExists('receipt_items');
    Schema::dropIfExists('receipts');
    Schema::dropIfExists('outlets');
});

test('it queues a receipt webhook only after the transaction commits', function () {
    config(['services.receipt_webhook.enabled' => true]);
    Queue::fake();

    DB::transaction(function () {
        $receipt = createWebhookReceipt();

        Queue::assertNothingPushed();

        ReceiptItem::create([
            'id' => '01JWEBHOOKITEM0000000000001',
            'receipt_id' => $receipt->id,
            'name' => 'Teh',
            'price' => '2.00',
            'quantity' => '1.000',
            'net_sale' => '2.00',
            'sold_by' => '1',
        ]);
    });

    Queue::assertPushed(DeliverReceiptCreatedWebhook::class, function (DeliverReceiptCreatedWebhook $job) {
        return $job->receiptId === '01JWEBHOOKRECEIPT00000000001'
            && Str::isUuid($job->eventId);
    });
});

test('it posts a signed, complete receipt payload', function () {
    $receipt = DB::transaction(function () {
        $receipt = createWebhookReceipt();

        ReceiptItem::create([
            'id' => '01JWEBHOOKITEM0000000000001',
            'receipt_id' => $receipt->id,
            'item_id' => '01JWEBHOOKPRODUCT00000000001',
            'sku' => 'TEH-HOT',
            'name' => 'Teh',
            'price' => '2.00',
            'quantity' => '1.000',
            'gross_amount' => '2.00',
            'total_discount' => '0.00',
            'total_tax' => '0.00',
            'net_sale' => '2.00',
            'modifiers' => [],
            'variants' => ['name' => 'HOT'],
            'discounts' => [],
            'taxes' => [],
            'sold_by' => '1',
            'comment' => '',
        ]);

        return $receipt;
    });

    config(['services.receipt_webhook.enabled' => true]);
    Http::fake([
        'https://receiver.example.test/*' => Http::response('', 202),
    ]);

    $eventId = '0c02f913-57ca-4d45-9e84-a6f5d1f35229';
    (new DeliverReceiptCreatedWebhook($receipt->id, $eventId))
        ->handle(app(ReceiptCreatedWebhookPayload::class));

    Http::assertSent(function ($request) use ($eventId) {
        $payload = json_decode($request->body(), true, flags: JSON_THROW_ON_ERROR);
        $timestamp = $request->header('X-MTS-Timestamp')[0];

        expect($request->url())->toBe('https://receiver.example.test/webhooks/receipts')
            ->and($request->method())->toBe('POST')
            ->and($payload['event'])->toBe('receipt.created')
            ->and($payload['event_id'])->toBe($eventId)
            ->and($payload['data']['receipt']['number'])->toBe('INV001-000220')
            ->and($payload['data']['receipt']['status'])->toBe(['code' => '1', 'name' => 'sale'])
            ->and($payload['data']['receipt']['payment']['amount_received'])->toBe('2.00')
            ->and($payload['data']['receipt']['totals']['total'])->toBe('2.00')
            ->and($payload['data']['receipt']['items'])->toHaveCount(1)
            ->and($payload['data']['receipt']['items'][0])->toMatchArray([
                'name' => 'Teh',
                'quantity' => '1.000',
                'unit_price' => '2.00',
                'variants' => ['name' => 'HOT'],
            ])
            ->and($request->header('X-MTS-Signature')[0])->toBe(
                'v1='.hash_hmac('sha256', $timestamp.'.'.$request->body(), 'test-webhook-secret')
            );

        return true;
    });
});

test('it emits a refund lifecycle event when an existing receipt is refunded', function () {
    $receipt = createWebhookReceipt();

    config(['services.receipt_webhook.enabled' => true]);
    Queue::fake();

    DB::transaction(function () use ($receipt) {
        $receipt->update([
            'receipt_status' => '2',
            'refunded_receipt_id' => '01JWEBHOOKORIGINAL00000000001',
        ]);

        Queue::assertNothingPushed();
    });

    Queue::assertPushed(DeliverReceiptCreatedWebhook::class, function (DeliverReceiptCreatedWebhook $job) use ($receipt) {
        return $job->receiptId === $receipt->id
            && $job->event === 'receipt.refunded';
    });
});

test('it classifies a newly created refund receipt as refunded', function () {
    config(['services.receipt_webhook.enabled' => true]);
    Queue::fake();

    DB::transaction(fn () => createWebhookReceipt([
        'id' => '01JWEBHOOKREFUND0000000000001',
        'receipt_status' => '2',
        'refunded_receipt_id' => '01JWEBHOOKRECEIPT00000000001',
    ]));

    Queue::assertPushed(DeliverReceiptCreatedWebhook::class, function (DeliverReceiptCreatedWebhook $job) {
        return $job->event === 'receipt.refunded';
    });
});

test('it emits a cancellation lifecycle event when an existing receipt is cancelled', function () {
    $receipt = createWebhookReceipt();

    config(['services.receipt_webhook.enabled' => true]);
    Queue::fake();

    DB::transaction(fn () => $receipt->update(['receipt_status' => '3']));

    Queue::assertPushed(DeliverReceiptCreatedWebhook::class, function (DeliverReceiptCreatedWebhook $job) use ($receipt) {
        return $job->receiptId === $receipt->id
            && $job->event === 'receipt.cancelled';
    });
});

test('it emits an update lifecycle event for a non-status receipt change', function () {
    $receipt = createWebhookReceipt();

    config(['services.receipt_webhook.enabled' => true]);
    Queue::fake();

    DB::transaction(fn () => $receipt->update(['remarks' => 'Customer requested a copy']));

    Queue::assertPushed(DeliverReceiptCreatedWebhook::class, function (DeliverReceiptCreatedWebhook $job) use ($receipt) {
        return $job->receiptId === $receipt->id
            && $job->event === 'receipt.updated';
    });
});

test('it batches partial refunds for receipt items into one post-commit webhook', function () {
    $receipt = createWebhookReceipt();
    $firstItem = createWebhookReceiptItem($receipt->id, '01JWEBHOOKITEM0000000000001');
    $secondItem = createWebhookReceiptItem($receipt->id, '01JWEBHOOKITEM0000000000002');

    config(['services.receipt_webhook.enabled' => true]);
    Queue::fake();

    DB::transaction(function () use ($firstItem, $secondItem) {
        $firstItem->update(['is_refunded' => true, 'total_refunded' => '2.00']);
        $secondItem->update(['is_refunded' => true, 'total_refunded' => '2.00']);

        Queue::assertNothingPushed();
    });

    Queue::assertPushed(DeliverReceiptCreatedWebhook::class, 1);
    Queue::assertPushed(DeliverReceiptCreatedWebhook::class, function (DeliverReceiptCreatedWebhook $job) use ($receipt, $firstItem, $secondItem) {
        return $job->receiptId === $receipt->id
            && $job->event === 'receipt.item_refunded'
            && $job->affectedReceiptItemIds === [$firstItem->id, $secondItem->id];
    });
});

test('it discards lifecycle webhooks from a rolled-back transaction', function () {
    config(['services.receipt_webhook.enabled' => true]);
    Queue::fake();

    try {
        DB::transaction(function () {
            createWebhookReceipt(['id' => '01JWEBHOOKROLLEDBACK00000001']);

            throw new RuntimeException('rollback');
        });
    } catch (RuntimeException) {
    }

    Queue::assertNothingPushed();

    DB::transaction(fn () => createWebhookReceipt(['id' => '01JWEBHOOKCOMMITTED000000001']));

    Queue::assertPushed(DeliverReceiptCreatedWebhook::class, 1);
});

test('it throws for an unsuccessful response so the queue retries the delivery', function () {
    $receipt = createWebhookReceipt();

    config(['services.receipt_webhook.enabled' => true]);
    Http::fake([
        'https://receiver.example.test/*' => Http::response('', 503),
    ]);

    expect(fn () => (new DeliverReceiptCreatedWebhook(
        $receipt->id,
        '0c02f913-57ca-4d45-9e84-a6f5d1f35229',
    ))->handle(app(ReceiptCreatedWebhookPayload::class)))
        ->toThrow(RuntimeException::class, 'Receipt webhook endpoint returned HTTP 503.');
});

function createWebhookReceipt(array $overrides = []): Receipt
{
    DB::table('outlets')->updateOrInsert(
        ['id' => '01JWEBHOOKOUTLET000000000001'],
        ['name' => 'MTS Test Outlet', 'created_at' => now(), 'updated_at' => now()],
    );

    return Receipt::create(array_replace([
        'id' => '01JWEBHOOKRECEIPT00000000001',
        'show_uuid' => 'INV001-000220',
        'outlet_id' => '01JWEBHOOKOUTLET000000000001',
        'shift_id' => '01JWEBHOOKSHIFT0000000000001',
        'staff_id' => '01JWEBHOOKSTAFF0000000000001',
        'staff_name' => 'Syad',
        'ordered_by_staff_id' => '01JWEBHOOKSTAFF0000000000001',
        'ordered_by_staff_name' => 'Syad',
        'cash' => '2.00',
        'payment_type' => 'QR Pay',
        'order_option' => 'Dine in',
        'receipt_status' => '1',
        'total_discount' => '0.00',
        'payable_amount' => '2.00',
        'gross_sale' => '2.00',
        'net_sale' => '2.00',
        'total_taxes' => '0.00',
        'total_included_taxes' => '0.00',
        'total_cash_rounding' => '0.00',
        'adjusted_price' => '0.00',
        'open_order_name' => 'Order - 16:12',
        'running_number' => '71',
        'remarks' => '',
    ], $overrides));
}

function createWebhookReceiptItem(string $receiptId, string $id): ReceiptItem
{
    return ReceiptItem::create([
        'id' => $id,
        'receipt_id' => $receiptId,
        'name' => 'Teh',
        'price' => '2.00',
        'quantity' => '1.000',
        'gross_amount' => '2.00',
        'net_sale' => '2.00',
        'is_refunded' => false,
        'total_refunded' => '0.00',
        'sold_by' => '1',
    ]);
}
