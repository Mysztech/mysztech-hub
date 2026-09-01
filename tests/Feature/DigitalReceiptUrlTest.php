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

    $downloadUrl = $receipt->digitalReceiptDownloadUrl();

    expect($downloadUrl)
        ->toContain('/digital-receipts/01ARZ3NDEKTSV4RRFFQ69G5FAV/download')
        ->and(URL::hasValidSignature(Request::create($downloadUrl)))
        ->toBeTrue();
});

test('a signed digital receipt URL opens the customer-facing receipt', function () {
    $receipt = new Receipt([
        'id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV',
        'show_uuid' => 'R-1001',
        'payable_amount' => 25.50,
        'payment_type' => 'Cash',
        'created_at' => now(),
    ]);
    $receipt->setAttribute('e_invoice_url', 'https://myinvois.hasil.gov.my/einvoice/receipt-1001');
    $receipt->exists = true;
    $outlet = new Outlet(['name' => 'MHub Cafe']);
    $outlet->setRelation('receiptSetting', null);
    $receipt->setRelation('outlet', $outlet)
        ->setRelation('receiptItems', collect());

    Route::bind('receipt', fn () => $receipt);

    $response = $this->get($receipt->digitalReceiptUrl());

    $response
        ->assertOk()
        ->assertSeeText('MHub Cafe')
        ->assertSeeText('Payment successful')
        ->assertSeeText('RM 25.50')
        ->assertSeeText('E-Invoice')
        ->assertSee('E-Invoice QR Code')
        ->assertSee('href="https://myinvois.hasil.gov.my/einvoice/receipt-1001"', false)
        ->assertSeeText('Open e-Invoice')
        ->assertSeeText('Download PDF');

    $downloadResponse = $this->get($receipt->digitalReceiptDownloadUrl());

    $downloadResponse->assertOk();
    expect($downloadResponse->headers->get('content-type'))->toContain('application/pdf')
        ->and($downloadResponse->headers->get('content-disposition'))->toContain('attachment');
});
