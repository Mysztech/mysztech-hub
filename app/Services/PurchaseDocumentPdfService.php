<?php

namespace App\Services;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderReceipt;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PurchaseDocumentPdfService
{
    public function purchaseOrder(PurchaseOrder $order): StreamedResponse
    {
        $order->loadMissing(['company', 'outlet', 'supplier', 'items']);

        return $this->download(
            $order,
            'Purchase Order',
            $order->number,
            $order->issued_at ?? $order->created_at,
            $order->status,
            $order->notes,
            $order->items->map(fn ($item): array => [
                'name' => $item->name,
                'quantity' => $item->ordered_quantity,
                'unit_cost' => $item->unit_cost,
            ])->all(),
            'purchase-order',
        );
    }

    public function goodsReceiveNote(PurchaseOrderReceipt $receipt): StreamedResponse
    {
        $receipt->loadMissing([
            'purchaseOrder.company',
            'purchaseOrder.outlet',
            'purchaseOrder.supplier',
            'items.purchaseOrderItem',
        ]);

        $order = $receipt->purchaseOrder;

        return $this->download(
            $order,
            'Goods Receive Note',
            "GRN-{$receipt->id}",
            $receipt->received_at,
            'received',
            $receipt->notes,
            $receipt->items->map(fn ($item): array => [
                'name' => $item->purchaseOrderItem->name,
                'quantity' => $item->received_quantity,
                'unit_cost' => $item->purchaseOrderItem->unit_cost,
            ])->all(),
            'goods-receive-note',
        );
    }

    private function download(
        PurchaseOrder $order,
        string $title,
        string $number,
        mixed $date,
        string $status,
        ?string $notes,
        array $lines,
        string $filenamePrefix,
    ): StreamedResponse {
        $filename = $filenamePrefix.'-'.(Str::slug($number) ?: 'document').'.pdf';

        return response()->streamDownload(function () use ($order, $title, $number, $date, $status, $notes, $lines): void {
            echo Pdf::loadView('pdf.purchase-document', compact('order', 'title', 'number', 'date', 'status', 'notes', 'lines'))->output();
        }, $filename, ['Content-Type' => 'application/pdf']);
    }
}
