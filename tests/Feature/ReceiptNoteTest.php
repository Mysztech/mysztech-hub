<?php

use App\Http\Resources\v1\ReceiptResource;
use App\Models\Receipt;
use Illuminate\Http\Request;

test('receipt note is fillable, returned by the API and shown separately from remarks', function () {
    $receipt = new Receipt([
        'id' => 'receipt-1',
        'remarks' => 'Order remark',
        'receipt_note' => 'Receipt note',
        'created_at' => now(),
    ]);
    $receipt->setRelation('staff', null);
    $receipt->setRelation('orderedBy', null);
    $receipt->setRelation('receiptItems', collect());

    $data = (new ReceiptResource($receipt))->toArray(Request::create('/'));

    expect($data['remarks'])->toBe('Order remark')
        ->and($data['receipt_note'])->toBe('Receipt note');

    $html = view('filament.customer.actions.receipt-detail', ['record' => $receipt])->render();
    expect($html)->toContain('Order remark', 'Receipt Note', 'Receipt note');

    $receipt->receipt_note = null;
    $html = view('filament.customer.actions.receipt-detail', ['record' => $receipt])->render();
    expect($html)->toContain('Order remark')->not->toContain('Receipt Note');
});
