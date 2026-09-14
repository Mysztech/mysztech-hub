<?php

use App\Models\OnlineOrder;
use App\Models\OnlineOrderEvent;
use App\Models\OnlineOrderItem;
use App\Models\Outlet;
use App\Support\OnlineOrdering\PublicOnlineOrderData;

function publicOrderForTracking(string $status = OnlineOrder::SUBMITTED): OnlineOrder
{
    $order = new OnlineOrder([
        'order_number' => 'WEB-000123',
        'public_token' => str_repeat('a', 48),
        'status' => $status,
        'payment_status' => 'unpaid',
        'payment_method' => 'pay_at_pickup',
        'fulfillment_type' => 'pickup',
        'customer_name' => 'Private Customer',
        'customer_phone' => '0123456789',
        'customer_email' => 'private@example.test',
        'remarks' => 'Do not expose this note',
        'subtotal' => 24.00,
        'tax_amount' => 1.50,
        'total_amount' => 25.50,
    ]);
    $order->created_at = now()->subMinutes(10);
    $order->updated_at = now();

    $outlet = new Outlet([
        'name' => 'MHub Cafe',
        'address' => '1 Main Street',
        'phone_no' => '0312345678',
    ]);
    $item = new OnlineOrderItem([
        'item_name' => 'Iced Latte',
        'quantity' => 2,
        'line_total' => 25.50,
        'remarks' => 'Private item note',
        'variant_snapshot' => ['cost' => 1.00],
        'modifier_snapshot' => ['internal' => true],
    ]);
    $submitted = new OnlineOrderEvent([
        'event' => 'submitted',
        'to_status' => OnlineOrder::SUBMITTED,
        'actor_id' => 'private-staff-id',
        'metadata' => ['reason' => 'Private staff note'],
    ]);
    $submitted->created_at = now()->subMinutes(10);

    $order->setRelation('outlet', $outlet);
    $order->setRelation('items', collect([$item]));
    $order->setRelation('events', collect([$submitted]));

    return $order;
}

test('public tracking data only contains customer-safe order fields', function () {
    $data = (new PublicOnlineOrderData(publicOrderForTracking()))->toArray();

    expect($data)
        ->toMatchArray([
            'order_number' => 'WEB-000123',
            'status' => OnlineOrder::SUBMITTED,
            'status_label' => 'Order received',
            'status_message' => 'Waiting for the store to accept your order.',
            'is_terminal' => false,
            'payment_method' => 'Pay At Pickup',
            'subtotal' => 24.0,
            'tax_amount' => 1.5,
        ])
        ->and($data['items'])->toBe([
            ['name' => 'Iced Latte', 'quantity' => 2.0, 'line_total' => 25.5],
        ])
        ->and($data['timeline'])->toBe([
            ['status' => OnlineOrder::SUBMITTED, 'label' => 'Order received', 'occurred_at' => $data['timeline'][0]['occurred_at']],
        ])
        ->and($data)->not->toHaveKey('tracking_token')
        ->and($data)->not->toHaveKey('customer_name')
        ->and($data)->not->toHaveKey('remarks')
        ->and(json_encode($data))->not->toContain('Private Customer')
        ->and(json_encode($data))->not->toContain('private@example.test')
        ->and(json_encode($data))->not->toContain('Private staff note');
});

test('public tracking data recognises ready and terminal statuses', function () {
    $ready = (new PublicOnlineOrderData(publicOrderForTracking(OnlineOrder::READY)))->toArray();
    $completed = (new PublicOnlineOrderData(publicOrderForTracking(OnlineOrder::COMPLETED)))->toArray();

    expect($ready['status_label'])->toBe('Ready for collection')
        ->and($ready['is_terminal'])->toBeFalse()
        ->and($completed['status_label'])->toBe('Order collected')
        ->and($completed['is_terminal'])->toBeTrue();
});

test('public tracking data labels payment decisions for customers', function () {
    $order = publicOrderForTracking();
    $order->payment_status = OnlineOrder::PAYMENT_PAID;

    expect((new PublicOnlineOrderData($order))->toArray()['payment_status_label'])->toBe('Paid');

    $order->payment_status = OnlineOrder::PAYMENT_REJECTED;

    expect((new PublicOnlineOrderData($order))->toArray()['payment_status_label'])->toBe('Payment rejected');
});

test('the tracking page has a stable public URL outside the storefront slug route', function () {
    $url = route('online-orders.track', ['publicToken' => str_repeat('a', 48)]);

    expect($url)->toContain('/track-order/'.str_repeat('a', 48));
});

test('the tracking page renders the safe tracking representation', function () {
    $order = (new PublicOnlineOrderData(publicOrderForTracking()))->toArray();

    $page = view('online-orders.track', [
        'order' => $order,
        'statusUrl' => url('/api/online/v1/orders/'.str_repeat('a', 48)),
    ])->render();

    expect($page)->toContain('Order received')
        ->and($page)->toContain('Iced Latte')
        ->and($page)->not->toContain('Private Customer');
});
