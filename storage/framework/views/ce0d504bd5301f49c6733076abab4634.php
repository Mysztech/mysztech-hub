<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Track order <?php echo e($order['order_number']); ?></title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        html, body { max-width: 100%; overflow-x: hidden; }
        body {
            margin: 0;
            min-width: 320px;
            background: #f6f8fc;
            color: #111827;
            font-family: "Instrument Sans", Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        main { width: min(100%, 1140px); margin: 0 auto; padding: 32px 24px 52px; }
        .card { border: 1px solid #e5e7eb; border-radius: 24px; background: #fff; box-shadow: 0 1px 2px rgb(15 23 42 / 4%); }
        .storefront-header { overflow: hidden; margin-bottom: 24px; }
        .storefront-hero { position: relative; overflow: hidden; padding: 28px 30px; background: #e05a18; color: #fff; }
        .storefront-hero::before, .storefront-hero::after { position: absolute; border-radius: 999px; content: ""; pointer-events: none; }
        .storefront-hero::before { top: -92px; right: -40px; width: 225px; height: 225px; background: rgb(255 255 255 / 10%); }
        .storefront-hero::after { right: 18%; bottom: -125px; width: 250px; height: 250px; background: rgb(0 0 0 / 5%); }
        .hero-content { position: relative; z-index: 1; }
        .eyebrow { margin: 0 0 7px; color: #c4370a; font-size: 12px; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; }
        .storefront-hero .eyebrow { color: rgb(255 255 255 / 75%); }
        h1 { margin: 0; font-size: clamp(25px, 3vw, 36px); line-height: 1.15; letter-spacing: -.035em; }
        .store-details { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 24px; align-items: center; padding: 18px 30px; }
        .store-contact { display: flex; align-items: flex-start; gap: 12px; min-width: 0; }
        .store-contact::before { flex: 0 0 auto; width: 20px; height: 20px; margin-top: 1px; background: #e05a18; border-radius: 7px 7px 7px 0; content: ""; transform: rotate(-45deg); }
        .store-contact > div { min-width: 0; }
        .store-contact p { margin: 0; color: #4b5563; font-size: 14px; line-height: 1.55; }
        .store-contact p + p { margin-top: 2px; }
        .store-contact a { color: #c4370a; font-weight: 700; }
        .tracking-tag { display: inline-flex; align-items: center; min-height: 36px; border-radius: 10px; padding: 7px 11px; background: #fff0e5; color: #c4370a; font-size: 13px; font-weight: 700; white-space: nowrap; }
        .tracking-tag::before { width: 7px; height: 7px; margin-right: 7px; border-radius: 50%; background: #e05a18; content: ""; }
        .content-grid { display: grid; gap: 20px; }
        .status { overflow: hidden; }
        .status-main { position: relative; overflow: hidden; padding: 27px 30px; background: linear-gradient(135deg, #fc671e, #e05a18); color: #fff; }
        .status-main::after { position: absolute; top: -70px; right: 8%; width: 175px; height: 175px; border: 1px solid rgb(255 255 255 / 17%); border-radius: 50%; content: ""; }
        .status-main > * { position: relative; z-index: 1; }
        .status-main .eyebrow { color: rgb(255 255 255 / 75%); }
        .status-main h2 { margin: 0; font-size: 24px; letter-spacing: -.02em; }
        .status-main p { margin: 8px 0 0; font-size: 15px; line-height: 1.5; }
        .details { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); padding: 18px 30px; }
        .details > div + div { border-left: 1px solid #f0f1f3; padding-left: 26px; }
        .details span { display: block; color: #6b7280; font-size: 12px; }
        .details strong { display: block; margin-top: 4px; font-size: 14px; }
        .timeline, .summary { padding: 26px 28px; }
        .timeline h2, .summary h2 { margin: 0 0 18px; font-size: 18px; letter-spacing: -.02em; }
        .timeline-list { display: grid; gap: 0; margin: 0; padding: 0; list-style: none; }
        .timeline-item { position: relative; min-height: 52px; padding: 0 0 16px 30px; }
        .timeline-item::before { position: absolute; top: 3px; left: 0; width: 12px; height: 12px; border: 3px solid #fc671e; border-radius: 50%; background: #fff; content: ""; }
        .timeline-item:not(:last-child)::after { position: absolute; top: 17px; bottom: 0; left: 5px; width: 2px; background: #ffddc5; content: ""; }
        .timeline-item strong { display: block; font-size: 14px; }
        .timeline-item time { display: block; margin-top: 3px; color: #64748b; font-size: 12px; }
        .summary { padding: 22px; }
        .item { display: flex; justify-content: space-between; gap: 16px; min-width: 0; padding: 11px 0; border-bottom: 1px solid #f1f5f9; }
        .item > div:first-child { min-width: 0; }
        .item-name { font-size: 14px; font-weight: 700; }
        .item-quantity { margin-top: 3px; color: #64748b; font-size: 12px; }
        .item-total { flex: 0 1 auto; max-width: 45%; overflow-wrap: anywhere; font-size: 14px; font-weight: 700; text-align: right; }
        .total { display: flex; justify-content: space-between; gap: 16px; margin-top: 16px; padding-top: 16px; border-top: 1px dashed #d1d5db; font-size: 18px; font-weight: 800; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; padding: 4px 0 0; }
        button { min-height: 44px; border: 1px solid #ffc19c; border-radius: 10px; padding: 9px 16px; background: #fff0e5; color: #c4370a; font: inherit; font-size: 14px; font-weight: 700; cursor: pointer; transition: background-color .15s ease, border-color .15s ease, transform .15s ease; }
        button:hover { border-color: #ffa06a; background: #ffddc5; transform: translateY(-1px); }
        button:focus-visible { outline: 3px solid #fe7933; outline-offset: 2px; }
        .refresh-status { min-height: 20px; margin: 0; color: #6b7280; font-size: 12px; }
        .help { padding: 18px 22px; color: #6b7280; font-size: 13px; line-height: 1.5; text-align: center; }
        .help p { margin: 0; }
        .help a { color: #c2410c; font-weight: 700; }
        @media (min-width: 768px) {
            main {
                padding-top: 40px;
            }
            .content-grid { grid-template-columns: minmax(0, 1.1fr) minmax(320px, .9fr); }
            .status, .actions, .refresh-status, .help { grid-column: 1 / -1; }
            .timeline { grid-column: 1; }
            .summary { grid-column: 2; }
            .actions { margin-top: 4px; }
        }
        @media (max-width: 600px) {
            main { width: 100%; max-width: 100%; overflow: hidden; padding: 12px 12px 28px; }
            .card { border-radius: 20px; }
            .storefront-header { margin-bottom: 16px; }
            .storefront-hero, .status-main { padding: 23px 20px; }
            .store-details { grid-template-columns: 1fr; gap: 14px; padding: 16px 20px; }
            .store-contact p { font-size: 13px; }
            .tracking-tag { justify-self: start; }
            h1 { font-size: 22px; }
            .status-main { padding: 22px 20px; }
            .status-main h2 { font-size: 22px; }
            .status-main p { font-size: 14px; }
            .details { gap: 0; padding: 15px 20px; }
            .details > div + div { border-left: 1px solid #e2e8f0; padding-left: 14px; }
            .details strong { font-size: 13px; }
            .timeline, .summary { padding: 21px 20px; }
            .timeline h2, .summary h2 { margin-bottom: 13px; }
            .timeline-item { min-height: 48px; padding-left: 27px; }
            .item { gap: 10px; }
            .item-name { overflow-wrap: anywhere; }
            .total { min-width: 0; }
            .total span:last-child { min-width: 0; overflow-wrap: anywhere; text-align: right; }
            .actions { width: 100%; max-width: 100%; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; padding: 4px 0 2px; }
            .actions button { width: 100%; min-height: 46px; padding: 9px 8px; font-size: 13px; }
            .refresh-status { padding: 0 8px; text-align: center; }
            .help { margin-top: 12px; padding: 16px 20px; font-size: 12px; }
        }
        @media (max-width: 360px) {
            .details { grid-template-columns: 1fr; gap: 12px; }
            .details > div + div { border-top: 1px solid #e2e8f0; border-left: 0; padding-top: 12px; padding-left: 0; }
            .actions { grid-template-columns: 1fr; }
        }
    </style>
</head>

<body>
    <main
        data-order-tracking
        data-status-url="<?php echo e($statusUrl); ?>"
        data-terminal="<?php echo e($order['is_terminal'] ? 'true' : 'false'); ?>"
    >
        <header class="card storefront-header" aria-label="Store details">
            <div class="storefront-hero">
                <div class="hero-content">
                    <p class="eyebrow">Order tracking</p>
                    <h1><?php echo e($order['outlet']['name'] ?? 'Store'); ?></h1>
                </div>
            </div>
            <div class="store-details">
                <div class="store-contact">
                    <div>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order['outlet']['address']): ?>
                            <p><?php echo e($order['outlet']['address']); ?></p>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order['outlet']['phone']): ?>
                            <p><a href="tel:<?php echo e($order['outlet']['phone']); ?>"><?php echo e($order['outlet']['phone']); ?></a></p>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                </div>
                <span class="tracking-tag">Live order updates</span>
            </div>
        </header>

        <div class="content-grid">
        <section class="card status" aria-labelledby="tracking-status-title">
            <div class="status-main">
                <p class="eyebrow">Order <?php echo e($order['order_number']); ?></p>
                <h2 id="tracking-status-title" data-tracking-status><?php echo e($order['status_label']); ?></h2>
                <p data-tracking-message><?php echo e($order['status_message']); ?></p>
            </div>
            <div class="details">
                <div>
                    <span>Payment</span>
                    <strong data-tracking-payment-status><?php echo e($order['payment_status_label']); ?></strong>
                </div>
                <div>
                    <span>Collection</span>
                    <strong><?php echo e($order['fulfillment_type']); ?></strong>
                </div>
            </div>
        </section>

        <section class="card timeline" aria-labelledby="order-progress-title">
            <h2 id="order-progress-title">Order progress</h2>
            <ol class="timeline-list" data-tracking-timeline>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $order['timeline']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $event): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoop($loop->index); ?><?php endif; ?>
                    <li class="timeline-item">
                        <strong><?php echo e($event['label']); ?></strong>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($event['occurred_at']): ?>
                            <time datetime="<?php echo e($event['occurred_at']); ?>"><?php echo e(\Carbon\Carbon::parse($event['occurred_at'])->timezone(config('app.timezone'))->format('d M Y, h:i A')); ?></time>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </li>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            </ol>
        </section>

        <section class="card summary" aria-labelledby="order-summary-title">
            <h2 id="order-summary-title">Your order</h2>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $order['items']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoop($loop->index); ?><?php endif; ?>
                <div class="item">
                    <div>
                        <div class="item-name"><?php echo e($item['name']); ?></div>
                        <div class="item-quantity"><?php echo e(rtrim(rtrim(number_format($item['quantity'], 3), '0'), '.')); ?> item(s)</div>
                    </div>
                    <div class="item-total">RM <?php echo e(number_format($item['line_total'], 2)); ?></div>
                </div>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            <div class="total"><span>Total</span><span>RM <?php echo e(number_format($order['total_amount'], 2)); ?></span></div>
        </section>

        <div class="actions">
            <button type="button" data-tracking-refresh>Refresh status</button>
            <button type="button" data-tracking-copy>Copy tracking link</button>
        </div>
        <p class="refresh-status" data-tracking-refresh-status aria-live="polite">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order['updated_at']): ?>
                Last updated <?php echo e(\Carbon\Carbon::parse($order['updated_at'])->timezone(config('app.timezone'))->format('d M Y, h:i A')); ?>.
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </p>

        <section class="card help">
            <p>Save this link so you can check your order status later.</p>
        </section>
        </div>
    </main>

    <?php echo app('Illuminate\Foundation\Vite')('resources/js/online-order-tracking.js'); ?>
</body>

</html>
<?php /**PATH D:\Projects\MHub\mts-pos-system-v2\resources\views/online-orders/track.blade.php ENDPATH**/ ?>