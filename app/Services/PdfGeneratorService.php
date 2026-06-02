<?php

namespace App\Services;

use App\Models\Receipt;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;

class PdfGeneratorService
{
    /**
     * Generate PDF for receipt on-demand
     * 
     * @param Receipt $receipt
     * @return string Storage path to the generated PDF
     */
    public function generateReceiptPdf(Receipt $receipt): string
    {
        // Make sure the relations are loaded (safe)
        $receipt->loadMissing(['outlet.receiptSetting', 'receiptItems']);

        // Generate PDF filename and path for storage
        $filename = 'receipt_' . $receipt->id . '_' . now()->format('Y-m-d_H-i-s') . '.pdf';
        $storagePath = 'temp/' . $filename;

        // Generate PDF
        $pdf = App::make('dompdf.wrapper');
        $pdf->setOption([
            'isPhpEnabled' => true,
            'enable_remote' => true,
            'enable_html5_parser' => true,
        ]);

        $pdf = $pdf->loadView('pdf-template.receipt-template', [
            'receipt' => $receipt,
            'receiptSetting' => $receipt->outlet?->receiptSetting,
        ])->setPaper('a4', 'portrait');

        $pdf->output();
        $domPdf = $pdf->getDomPDF();
        $canvas = $domPdf->get_canvas();

        // Set Page Number to Footer
        $canvas->page_text($canvas->get_width() - 50, $canvas->get_height() - 30, "{PAGE_NUM}/{PAGE_COUNT}", null, 10, [0, 0, 0]);

        // Get PDF content as string
        $pdfContent = $pdf->output();

        // Ensure temp directory exists
        Storage::makeDirectory('temp');

        // Upload PDF to storage
        Storage::put($storagePath, $pdfContent);

        return $storagePath;
    }

    /**
     * Generate PDF for invoice on-demand
     * 
     * @param Receipt $receipt
     * @return string Storage path to the generated PDF
     */
    public function generateInvoicePdf(Receipt $receipt): string
    {
        // Make sure the relations are loaded (safe)
        $receipt->loadMissing(['outlet.receiptSetting', 'receiptItems']);

        // Generate PDF filename and path for storage
        $filename = 'invoice_' . $receipt->id . '_' . now()->format('Y-m-d_H-i-s') . '.pdf';
        $storagePath = 'temp/' . $filename;

        // Generate PDF
        $pdf = App::make('dompdf.wrapper');
        $pdf->setOption([
            'isPhpEnabled' => true,
            'enable_remote' => true,
            'enable_html5_parser' => true,
        ]);

        $pdf = $pdf->loadView('pdf-template.invoice-template', [
            'receipt' => $receipt,
        ])->setPaper('a4', 'portrait');

        $pdf->output();
        $domPdf = $pdf->getDomPDF();
        $canvas = $domPdf->get_canvas();

        // Set Page Number to Footer
        $canvas->page_text($canvas->get_width() - 50, $canvas->get_height() - 30, "{PAGE_NUM}/{PAGE_COUNT}", null, 10, [0, 0, 0]);

        // Get PDF content as string
        $pdfContent = $pdf->output();

        // Ensure temp directory exists
        Storage::makeDirectory('temp');

        // Upload PDF to storage
        Storage::put($storagePath, $pdfContent);

        return $storagePath;
    }
}
