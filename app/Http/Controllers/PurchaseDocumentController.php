<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderReceipt;
use App\Services\PurchaseDocumentPdfService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PurchaseDocumentController extends Controller
{
    public function purchaseOrder(Request $request, PurchaseOrder $purchaseOrder, PurchaseDocumentPdfService $pdf): StreamedResponse
    {
        $this->authorizeOutlet($request, $purchaseOrder);

        return $pdf->purchaseOrder($purchaseOrder);
    }

    public function goodsReceiveNote(Request $request, PurchaseOrderReceipt $purchaseOrderReceipt, PurchaseDocumentPdfService $pdf): StreamedResponse
    {
        $this->authorizeOutlet($request, $purchaseOrderReceipt->outlet_id ? $purchaseOrderReceipt : $purchaseOrderReceipt->purchaseOrder()->firstOrFail());

        return $pdf->goodsReceiveNote($purchaseOrderReceipt);
    }

    private function authorizeOutlet(Request $request, PurchaseOrder|PurchaseOrderReceipt $document): void
    {
        $user = $request->user();

        if ($user?->isAdmin()) {
            return;
        }

        $staff = $user?->staff;

        abort_unless(
            $staff && $staff->company_id === $document->company_id && $staff->outlets()->whereKey($document->outlet_id)->exists(),
            403,
        );
    }
}
