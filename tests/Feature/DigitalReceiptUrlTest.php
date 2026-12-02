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
        'remarks' => 'Existing order remark',
        'receipt_note' => 'Thank you <guest>',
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
        ->assertSeeText('Remarks')
        ->assertSeeText('Existing order remark')
        ->assertSeeText('Receipt Note')
        ->assertSee('Thank you &lt;guest&gt;', false)
        ->assertSeeText('E-Invoice')
        ->assertSee('E-Invoice QR Code')
        ->assertSee('href="https://myinvois.hasil.gov.my/einvoice/receipt-1001"', false)
        ->assertSeeText('Open e-Invoice')
        ->assertDontSeeText('Download PDF');

    $this->view('pdf-template.receipt-template', [
        'receipt' => $receipt,
        'receiptSetting' => null,
    ])->assertSeeText('Receipt Note')->assertSee('Thank you &lt;guest&gt;', false);

    $receipt->receipt_note = null;
    $this->get($receipt->digitalReceiptUrl())->assertDontSeeText('Receipt Note');
});
