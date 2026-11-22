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
            'company',
            'outlet',
            'supplier',
            'purchaseOrder.company',
            'purchaseOrder.outlet',
            'purchaseOrder.supplier',
            'items.purchaseOrderItem',
            'items.inventoryTransaction',
        ]);

        $order = $receipt->purchaseOrder;
        $receipt->setRelation('company', $receipt->company ?? $order?->company);
        $receipt->setRelation('outlet', $receipt->outlet ?? $order?->outlet);
        $receipt->setRelation('supplier', $receipt->supplier ?? $order?->supplier);

        return $this->download(
            $receipt,
            'Goods Receive Note',
            "GRN-{$receipt->id}",
            $receipt->received_at,
            'received',
            $receipt->notes,
            $receipt->items->map(fn ($item): array => [
                'name' => $item->purchaseOrderItem?->name ?? $item->inventoryTransaction?->name ?? 'Item',
                'quantity' => $item->received_quantity,
                'unit_cost' => $item->purchaseOrderItem?->unit_cost ?? $item->inventoryTransaction?->unit_cost,
            ])->all(),
            'goods-receive-note',
        );
    }

    private function download(
        PurchaseOrder|PurchaseOrderReceipt $document,
        string $title,
        string $number,
        mixed $date,
        string $status,
        ?string $notes,
        array $lines,
        string $filenamePrefix,
    ): StreamedResponse {
        $filename = $filenamePrefix.'-'.(Str::slug($number) ?: 'document').'.pdf';

        return response()->streamDownload(function () use ($document, $title, $number, $date, $status, $notes, $lines): void {
            echo Pdf::loadView('pdf.purchase-document', compact('document', 'title', 'number', 'date', 'status', 'notes', 'lines'))->output();
        }, $filename, ['Content-Type' => 'application/pdf']);
    }
}
