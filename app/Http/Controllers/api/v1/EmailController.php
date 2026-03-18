<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\Http\Controllers\Controller;
use App\Http\Requests\v1\SendReceiptEmailRequest;
use App\Jobs\SendReceiptWithCleanup;
use App\Models\Receipt;
use App\Models\User;
use App\Services\PdfGeneratorService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;

class EmailController extends Controller
{
    protected $pdfGenerator;

    public function __construct(PdfGeneratorService $pdfGenerator)
    {
        $this->pdfGenerator = $pdfGenerator;
    }

    public function sendReceiptEmail(SendReceiptEmailRequest $request)
    {
        $validated = $request->validated();
        $receiptId = $validated['receipt_id'];
        $email = $validated['email'];

        try {
            // eager load receiptSetting via outlet
            $receipt = Receipt::with(['receiptItems', 'outlet.receiptSetting', 'staff'])->find($receiptId);

            if (!$receipt) {
                return $this->return_api(
                    false,
                    Response::HTTP_NOT_FOUND,
                    "Receipt not found",
                    null,
                    null
                );
            }

            // Generate PDF on-demand using service
            $pdfPath = $this->pdfGenerator->generateReceiptPdf($receipt);

            // Queue job to send email with PDF attachment and auto-cleanup
            SendReceiptWithCleanup::dispatch($receipt, $email, $pdfPath);

            return $this->return_api(
                true,
                Response::HTTP_OK,
                "The receipt email is being sent and should arrive shortly.",
                null,
                null,
            );
        } catch (Throwable $th) {
            return $this->return_api(
                false,
                Response::HTTP_INTERNAL_SERVER_ERROR,
                $th->getMessage(),
                null,
                null
            );
        }
    }

    /**
     * Test route to preview PDF design
     */
    public function testReceiptPdf($receiptId)
    {
        $receipt = Receipt::with(['receiptItems.item', 'staff', 'outlet.receiptSetting'])->findOrFail($receiptId);

        // pass receiptSetting too
        $receiptSetting = $receipt->outlet?->receiptSetting;

        $pdf = Pdf::loadView('pdf-template.receipt-template', [
            'receipt' => $receipt,
            'receiptSetting' => $receiptSetting,
        ]);

        return $pdf->stream('receipt_' . $receipt->id . '.pdf');
    }

    /**
     * Test route to preview Invoice PDF design
     */
    public function testInvoicePdf($receiptId)
    {
        $receipt = Receipt::with(['receiptItems.item', 'staff', 'outlet.receiptSetting'])->findOrFail($receiptId);

        $pdf = Pdf::loadView('pdf-template.invoice-template', compact('receipt'));

        return $pdf->stream('invoice_' . $receipt->id . '.pdf');
    }
}
