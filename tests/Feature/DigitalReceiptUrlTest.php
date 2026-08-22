<?php

use App\Http\Resources\v1\ReceiptResource;
use App\Models\Outlet;
use App\Models\Receipt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;

test('a receipt API response includes a valid signed digital receipt URL', function () {
    $receipt = new Receipt([
        'id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV',
    ]);

    $payload = (new ReceiptResource($receipt))->resolve();
    $url = $payload['digital_receipt_url'];

    expect($url)
        ->toContain('/digital-receipts/01ARZ3NDEKTSV4RRFFQ69G5FAV')
        ->and(URL::hasValidSignature(Request::create($url)))
        ->toBeTrue();
});

test('a signed digital receipt URL opens the customer-facing receipt', function () {
    $receipt = new Receipt([
        'id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV',
        'show_uuid' => 'R-1001',
        'payable_amount' => 25.50,
        'payment_type' => 'Cash',
    ]);
    $receipt->exists = true;
    $receipt->setRelation('outlet', new Outlet(['name' => 'MHub Cafe']))
        ->setRelation('receiptItems', collect());

    Route::bind('receipt', fn () => $receipt);

    $response = $this->get($receipt->digitalReceiptUrl());

    $response
        ->assertOk()
        ->assertSeeText('MHub Cafe')
        ->assertSeeText('Payment successful')
        ->assertSeeText('RM 25.50');
});
