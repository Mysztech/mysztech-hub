<?php

namespace App\Http\Controllers;

use App\Models\Receipt;
use Barryvdh\DomPDF\Facade\Pdf;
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
        $this->loadReceiptRelations($receipt);

        return view('digital-receipts.show', compact('receipt'));
    }

    /**
     * Download the same receipt as a PDF from the customer-facing receipt page.
     */
    public function download(Receipt $receipt)
    {
        $this->loadReceiptRelations($receipt);

        return Pdf::loadView('pdf-template.receipt-template', [
            'receipt' => $receipt,
            'receiptSetting' => $receipt->outlet?->receiptSetting,
        ])
            ->setPaper('a4', 'portrait')
            ->download('receipt_'.$receipt->id.'.pdf');
    }

    private function loadReceiptRelations(Receipt $receipt): void
    {
        $receipt->loadMissing(['outlet.receiptSetting', 'receiptItems']);
    }
}
