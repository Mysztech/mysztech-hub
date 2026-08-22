<?php

namespace App\Http\Controllers;

use App\Models\Receipt;
use Illuminate\View\View;

class DigitalReceiptController extends Controller
{
    /**
     * Render the customer-facing receipt opened from the POS QR code.
     *
     * The route's `signed` middleware validates the QR-code URL before the
     * receipt is rendered.
     */
    public function show(Receipt $receipt): View
    {
        $receipt->loadMissing(['outlet', 'receiptItems']);

        return view('digital-receipts.show', compact('receipt'));
    }
}
