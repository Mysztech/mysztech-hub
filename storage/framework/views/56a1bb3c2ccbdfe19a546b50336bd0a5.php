<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt #<?php echo e($receipt->show_uuid ?? $receipt->id); ?></title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px 16px;
            background: #f3f4f6;
            color: #1f2937;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        .receipt {
            width: min(100%, 460px);
            margin: 0 auto;
            padding: 28px 22px;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 10px 28px rgb(15 23 42 / 12%);
        }
        .merchant, .notice, .footer { text-align: center; }
        .merchant h1 { margin: 0; font-size: 22px; }
        .merchant p, .footer { margin: 6px 0 0; color: #6b7280; font-size: 13px; line-height: 1.5; }
        .notice { margin: 22px 0; color: #047857; font-size: 14px; font-weight: 600; }
        .meta { margin: 22px 0; padding: 14px 0; border-top: 1px dashed #d1d5db; border-bottom: 1px dashed #d1d5db; }
        .meta-row, .total-row, .item { display: flex; justify-content: space-between; gap: 16px; }
        .meta-row { padding: 3px 0; font-size: 13px; }
        .meta-row span:first-child { color: #6b7280; }
        .items { margin: 18px 0; }
        .item { padding: 12px 0; border-bottom: 1px solid #f1f5f9; align-items: flex-start; }
        .item-name { font-size: 14px; font-weight: 600; }
        .item-quantity { margin-top: 4px; color: #6b7280; font-size: 12px; }
        .item-total { flex: 0 0 auto; font-size: 14px; font-weight: 600; }
        .totals { margin-top: 18px; }
        .total-row { padding: 5px 0; font-size: 14px; }
        .total-row span:first-child { color: #4b5563; }
        .grand-total { margin-top: 8px; padding-top: 14px; border-top: 1px solid #d1d5db; font-size: 17px; font-weight: 700; }
        .grand-total span:first-child { color: #111827; }
        .e-invoice {
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px dashed #d1d5db;
            text-align: center;
        }
        .e-invoice h2 { margin: 0; font-size: 15px; }
        .e-invoice p { margin: 6px 0 14px; color: #6b7280; font-size: 12px; line-height: 1.5; }
        .e-invoice img { display: block; width: 140px; height: 140px; margin: 0 auto 14px; }
        .e-invoice-link { color: #047857; font-size: 13px; font-weight: 700; overflow-wrap: anywhere; }
        .footer { margin-top: 26px; }
    </style>
</head>

<body>
    <main class="receipt">
        <header class="merchant">
            <h1><?php echo e($receipt->outlet?->name ?? 'Receipt'); ?></h1>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($receipt->outlet?->address): ?>
                <p><?php echo e($receipt->outlet->address); ?></p>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($receipt->outlet?->phone_no): ?>
                <p><?php echo e($receipt->outlet->phone_no); ?></p>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </header>

        <p class="notice">Payment successful</p>

        <section class="meta" aria-label="Receipt details">
            <div class="meta-row"><span>Receipt no.</span><strong><?php echo e($receipt->show_uuid ?? $receipt->id); ?></strong></div>
            <div class="meta-row"><span>Date</span><strong><?php echo e($receipt->created_at?->timezone(config('app.timezone'))->format('d M Y, h:i A')); ?></strong></div>
            <div class="meta-row"><span>Payment</span><strong><?php echo e($receipt->payment_type ?? 'N/A'); ?></strong></div>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($receipt->table_name): ?>
                <div class="meta-row"><span>Table</span><strong><?php echo e($receipt->table_name); ?></strong></div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </section>

        <section class="items" aria-label="Purchased items">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $receipt->receiptItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoop($loop->index); ?><?php endif; ?>
                <?php
                    $itemTotal = $item->net_sale ?? (($item->price ?? 0) * ($item->quantity ?? 0) - ($item->total_discount ?? 0));
                ?>
                <div class="item">
                    <div>
                        <div class="item-name"><?php echo e($item->name); ?></div>
                        <div class="item-quantity"><?php echo e(rtrim(rtrim(number_format($item->quantity ?? 0, 3), '0'), '.')); ?> × RM <?php echo e(number_format($item->price ?? 0, 2)); ?></div>
                    </div>
                    <div class="item-total">RM <?php echo e(number_format($itemTotal, 2)); ?></div>
                </div>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                <p class="footer">Item details are unavailable for this receipt.</p>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </section>

        <section class="totals" aria-label="Receipt totals">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(($receipt->total_discount ?? 0) > 0): ?>
                <div class="total-row"><span>Discount</span><strong>-RM <?php echo e(number_format($receipt->total_discount, 2)); ?></strong></div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(($receipt->total_taxes ?? 0) > 0): ?>
                <div class="total-row"><span>Tax</span><strong>RM <?php echo e(number_format($receipt->total_taxes, 2)); ?></strong></div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <div class="total-row grand-total"><span>Total paid</span><strong>RM <?php echo e(number_format($receipt->payable_amount ?? 0, 2)); ?></strong></div>
        </section>

        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!empty($receipt->e_invoice_url)): ?>
            <section class="e-invoice" aria-label="E-Invoice">
                <h2>E-Invoice</h2>
                <p>Scan the QR code or use the link below to request your LHDN e-Invoice. Requests must be made within the current month.</p>
                <a href="<?php echo e($receipt->e_invoice_url); ?>" target="_blank" rel="noopener noreferrer">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=140x140&amp;data=<?php echo e(urlencode($receipt->e_invoice_url)); ?>" width="140" height="140" alt="E-Invoice QR Code">
                </a>
                <a class="e-invoice-link" href="<?php echo e($receipt->e_invoice_url); ?>" target="_blank" rel="noopener noreferrer">Open e-Invoice</a>
            </section>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

        <p class="footer">This is your digital receipt. Thank you for your purchase.</p>
    </main>
</body>

</html>
<?php /**PATH D:\Projects\MHub\mts-pos-system-v2\resources\views/digital-receipts/show.blade.php ENDPATH**/ ?>