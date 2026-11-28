<?php

use App\Models\Company;
use App\Models\InventoryTransaction;
use App\Models\Outlet;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseOrderReceipt;
use App\Models\PurchaseOrderReceiptItem;
use App\Models\Supplier;
use App\Models\Staff;
use App\Models\User;
use App\Services\PurchaseDocumentPdfService;

function purchaseOrderForPdf(): PurchaseOrder
{
    $order = new PurchaseOrder(['number' => 'PO-001', 'status' => PurchaseOrder::ISSUED, 'notes' => 'Leave at the back door.']);
    $order->id = 'PO-01';
    $order->issued_at = now();
    $order->setRelation('company', new Company(['name' => 'MHub']));
    $order->setRelation('outlet', new Outlet(['name' => 'Main Outlet', 'address' => '1 Main Street']));
    $order->setRelation('supplier', new Supplier(['name' => 'Flour Supply']));
    $order->setRelation('items', collect([new PurchaseOrderItem(['name' => 'Flour', 'ordered_quantity' => 2, 'unit_cost' => 3.5])]));

    return $order;
}

it('renders purchase orders and goods receive notes as PDF downloads', function () {
    $order = purchaseOrderForPdf();
    $receiptItem = new PurchaseOrderReceiptItem(['received_quantity' => 2]);
    $receiptItem->setRelation('purchaseOrderItem', $order->items->first());

    $receipt = new PurchaseOrderReceipt(['notes' => 'Received in good condition.']);
    $receipt->id = 'GRN-01';
    $receipt->received_at = now();
    $receipt->setRelation('purchaseOrder', $order);
    $receipt->setRelation('items', collect([$receiptItem]));

    $directReceiptItem = new PurchaseOrderReceiptItem(['received_quantity' => 3]);
    $directReceiptItem->setRelation('inventoryTransaction', new InventoryTransaction(['name' => 'Sugar', 'unit_cost' => 2.5]));
    $directReceipt = new PurchaseOrderReceipt(['notes' => 'Direct delivery.']);
    $directReceipt->id = 'GRN-02';
    $directReceipt->received_at = now();
    $directReceipt->setRelation('company', $order->company);
    $directReceipt->setRelation('outlet', $order->outlet);
    $directReceipt->setRelation('supplier', $order->supplier);
    $directReceipt->setRelation('items', collect([$directReceiptItem]));

    $pdf = app(PurchaseDocumentPdfService::class);

    foreach ([$pdf->purchaseOrder($order), $pdf->goodsReceiveNote($receipt), $pdf->goodsReceiveNote($directReceipt)] as $response) {
        ob_start();
        $response->sendContent();
        $content = ob_get_clean();

        expect($response->headers->get('content-type'))->toContain('application/pdf')
            ->and($content)->toStartWith('%PDF');
    }
});

it('shows purchase order stock, contacts and signing spaces', function () {
    $order = purchaseOrderForPdf();
    $order->setRelation('createdBy', (new Staff)->setRelation('user', new User(['name' => 'Amin', 'phone_no' => '123', 'email' => 'amin@example.com'])));
    $order->setRelation('supplier', new Supplier(['name' => 'Flour Supply', 'phone_no' => '456', 'email' => 'supplier@example.com']));

    $html = view('pdf.purchase-document', [
        'document' => $order, 'title' => 'Purchase Order', 'number' => $order->number,
        'date' => $order->issued_at, 'status' => $order->status, 'notes' => $order->notes,
        'lines' => [['name' => 'Flour', 'stock_balance' => 12.5, 'quantity' => 2, 'unit_cost' => 3.5]],
    ])->render();

    expect($html)->toContain('Current stock balance', '12.5', 'Remark', 'Amin', 'amin@example.com', 'supplier@example.com', 'Supplier signature', 'Person in charge signature');
});
