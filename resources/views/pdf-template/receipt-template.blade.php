<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Receipt - {{ $receipt->show_uuid ?? $receipt->id }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 20px;
        }

        .receipt-container {
            max-width: 400px;
            margin: 0 auto;
            background: #fff;
            padding: 24px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .divider {
            border-top: 1px dotted #9ca3af;
            margin: 12px 0;
        }

        .info-row {
            display: table;
            width: 100%;
            margin-bottom: 4px;
            font-size: 12px;
            color: #374151;
        }

        .info-row span {
            display: table-cell;
        }

        .info-row .label {
            width: 40%;
            text-align: left;
        }

        .info-row .colon {
            width: 5%;
            text-align: center;
        }

        .info-row .value {
            width: 55%;
            text-align: left;
            font-weight: 600;
        }

        .items-header {
            display: table;
            width: 100%;
            font-size: 12px;
            font-weight: bold;
            color: #374151;
            margin-bottom: 8px;
        }

        .items-header>div {
            display: table-cell;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
        }

        .items-table td {
            padding: 4px 0;
            font-size: 12px;
            color: #374151;
            vertical-align: top;
        }

        .col-item {
            width: 50%;
        }

        .col-qty {
            width: 16.67%;
            text-align: center;
        }

        .col-price {
            width: 16.67%;
            text-align: right;
        }

        .col-total {
            width: 16.67%;
            text-align: right;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .item-note {
            font-size: 11px;
            font-style: italic;
            color: #6b7280;
            padding-left: 4px;
            margin-top: 2px;
        }

        .totals-section {
            font-size: 12px;
            color: #374151;
        }

        .totals-row {
            display: table;
            width: 100%;
            margin-bottom: 4px;
        }

        .totals-row span {
            display: table-cell;
        }

        .totals-row span:first-child {
            width: 70%;
            text-align: left;
        }

        .totals-row span:last-child {
            width: 30%;
            text-align: right;
            font-weight: 600;
        }

        .totals-row.bold span {
            font-weight: bold;
        }

        .grand-total-row {
            display: table;
            width: 100%;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 16px;
        }

        .grand-total-row span {
            display: table-cell;
        }

        .grand-total-row span:first-child {
            width: 70%;
            text-align: left;
        }

        .grand-total-row span:last-child {
            width: 30%;
            text-align: right;
        }

        .footer {
            text-align: center;
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px dotted #9ca3af;
            font-size: 10px;
            color: #6b7280;
        }
    </style>
</head>

<body>
    <div class="receipt-container">
        {{-- Logo from Receipt Settings (printed logo) --}}
        @if (!empty($receiptSetting?->printed_logo))
            @php
                $logoUrl = Storage::disk('receipt')->url($receiptSetting->printed_logo);
                $logoData = null;
                $logoMime = 'image/png';

                try {
                    $imageContent = @file_get_contents($logoUrl);

                    if ($imageContent !== false) {
                        $logoData = base64_encode($imageContent);
                        $finfo = new finfo(FILEINFO_MIME_TYPE);
                        $logoMime = $finfo->buffer($imageContent);
                    }
                } catch (\Exception $e) {
                    // Silently fail
                }
            @endphp
            @if ($logoData)
                <div style="text-align: center; margin-bottom: 10px;">
                    <img src="data:{{ $logoMime }};base64,{{ $logoData }}" width="100" alt="Business Logo"
                        style="max-height: 80px; object-fit: contain;">
                </div>
            @endif
        @endif

        {{-- Company Name and Outlet Header --}}
        <div style="text-align: center; margin-bottom: 12px;">
            @if (!empty($receiptSetting?->header))
                <div style="font-size: 14px; font-weight: bold;">
                    {!! $receiptSetting->header !!}
                </div>
            @endif
            <div style="font-size: 14px; margin-top: 4px;">Welcome to {{ $receipt->outlet->name ?? 'POS System' }}</div>
        </div>

        <div class="divider"></div>

        {{-- Receipt ID and Date Section --}}
        @if ($receipt->show_uuid)
            <div class="info-row">
                <span class="label">Receipt ID</span>
                <span class="colon">:</span>
                <span class="value">{{ $receipt->show_uuid }}</span>
            </div>
        @endif
        @if ($receipt->formatted_date)
            <div class="info-row">
                <span class="label">Date</span>
                <span class="colon">:</span>
                <span class="value">{{ $receipt->formatted_date }}</span>
            </div>
        @endif

        <div class="divider"></div>

        {{-- Order Details --}}
        @if ($receipt->running_number)
            <div class="info-row">
                <span class="label">Order #</span>
                <span class="colon">:</span>
                <span class="value">{{ $receipt->running_number }}</span>
            </div>
        @endif
        @if ($receipt->table_name)
            <div class="info-row">
                <span class="label">Element</span>
                <span class="colon">:</span>
                <span class="value">{{ $receipt->table_name }}</span>
            </div>
        @endif
        <div class="info-row">
            <span class="label">Cashier</span>
            <span class="colon">:</span>
            <span class="value">{{ $receipt->staff_name ?? '' }}</span>
        </div>
        <div class="info-row">
            <span class="label">Ordered By</span>
            <span class="colon">:</span>
            <span class="value">{{ $receipt->ordered_by_staff_name ?? '' }}</span>
        </div>
        @if ($receipt->customer_name)
            <div class="info-row">
                <span class="label">Customer</span>
                <span class="colon">:</span>
                <span class="value">{{ $receipt->customer_name }}</span>
            </div>
        @endif
        @if ($receipt->order_option)
            <div class="info-row">
                <span class="label">Order Option</span>
                <span class="colon">:</span>
                <span class="value">{{ $receipt->order_option }}</span>
            </div>
        @endif
        @if ($receipt->payment_type)
            <div class="info-row">
                <span class="label">Payment Type</span>
                <span class="colon">:</span>
                <span class="value">{{ $receipt->payment_type }}</span>
            </div>
        @endif
        @if ($receipt->remarks)
            <div class="info-row">
                <span class="label">Remarks</span>
                <span class="colon">:</span>
                <span class="value">{{ $receipt->remarks }}</span>
            </div>
        @endif
        @if ($receipt->receipt_note !== null && $receipt->receipt_note !== '')
            <div class="info-row">
                <span class="label">Receipt Note</span>
                <span class="colon">:</span>
                <span class="value" style="white-space: pre-wrap; overflow-wrap: break-word;">{{ $receipt->receipt_note }}</span>
            </div>
        @endif

        <div class="divider"></div>

        {{-- Items Header --}}
        <table class="items-table">
            <tr style="font-weight: bold;">
                <td class="col-item">Item Name</td>
                <td class="col-qty text-center">Qty</td>
                <td class="col-price text-right">Price</td>
                <td class="col-total text-right">Total</td>
            </tr>
        </table>

        <div class="divider" style="margin-top: 0;"></div>

        {{-- Items List --}}
        @foreach ($receipt->receiptItems as $item)
            @php
                // Calculate original price before discount - matching receipt-detail logic
                $originalPrice = $item->price ?? ($item->unit_price ?? 0);
                $discountedPrice = $originalPrice;
                if ($item->discounts && $item->total_discount != '0.00') {
                    foreach ($item->discounts as $discount) {
                        $discountType = $discount['type'] ?? 1;
                        $discountValue = $discount['value'] ?? 0;

                        if ($discountType == 1) {
                            $discountAmount = $originalPrice * ($discountValue / 100);
                        } else {
                            $discountAmount = $discountValue;
                        }

                        $discountedPrice -= $discountAmount;
                    }
                }
            @endphp

            <table class="items-table">
                <tr>
                    <td class="col-item">{{ $item->name ?? $item->item_name }}</td>
                    <td class="col-qty text-center">{{ $item->formatted_quantity ?? $item->quantity }}</td>
                    <td class="col-price text-right">
                        @if ($item->discounts && $item->total_discount != '0.00' && count($item->discounts) > 0)
                            <span
                                style="text-decoration: line-through; color: #9ca3af;">{{ number_format($originalPrice, 2) }}</span><br>
                            <span
                                style="color: #16a34a; font-weight: bold;">{{ number_format($discountedPrice, 2) }}</span>
                        @else
                            {{ number_format($item->price ?? ($item->unit_price ?? 0), 2) }}
                        @endif
                    </td>
                    <td class="col-total text-right">
                        @if ($item->discounts && $item->total_discount != '0.00' && count($item->discounts) > 0)
                            <span
                                style="text-decoration: line-through; color: #9ca3af;">{{ number_format($originalPrice * ($item->quantity ?? 1), 2) }}</span><br>
                            <span
                                style="color: #16a34a; font-weight: bold;">{{ number_format($discountedPrice * ($item->quantity ?? 1), 2) }}</span>
                        @else
                            {{ number_format($item->gross_amount ?? ($item->price ?? ($item->unit_price ?? 0)) * ($item->quantity ?? 1), 2) }}
                        @endif
                    </td>
                </tr>
            </table>
            {{-- Variants --}}
            @if ($item->variants != null)
                <div class="item-note">{{ $item->variants['name'] }}</div>
            @endif
            {{-- Modifiers --}}
            @if ($item->modifiers != null)
                @foreach ($item->modifiers as $modifier)
                    <div class="item-note">
                        {{ $modifier['name'] }}:
                        {{ implode(', ', array_map(fn($opt) => $opt['name'], $modifier['modifier_options'])) }}
                    </div>
                @endforeach
            @endif
            {{-- Comment --}}
            @if ($item->comment)
                <div class="item-note">Note: {{ $item->comment }}</div>
            @endif
            {{-- Discounts --}}
            @if ($item->discounts && $item->total_discount != '0.00')
                @foreach ($item->discounts as $discount)
                    @php
                        $discountName = $discount['name'] ?? 'Discount';
                        $discountValue = $discount['value'] ?? 0;
                        $discountType = $discount['type'] ?? 1;

                        if ($discountType == 1) {
                            $discountAmount = $originalPrice * ($discountValue / 100);
                            $discountDisplay =
                                $discountName . ', -RM ' . number_format($discountAmount * ($item->quantity ?? 1), 2);
                        } else {
                            $discountDisplay =
                                $discountName . ', -RM ' . number_format($discountValue * ($item->quantity ?? 1), 2);
                        }
                    @endphp
                    <div class="item-note">({{ $discountDisplay }})</div>
                @endforeach
            @endif
            {{-- Dashed line after each item except the last --}}
            @if (!$loop->last)
                <div class="divider" style="margin: 8px 0;"></div>
            @endif
        @endforeach

        <div class="divider"></div>

        {{-- Totals Section --}}
        <div class="totals-section">
            <div class="totals-row">
                <span>Subtotal</span>
                <span>{{ number_format($receipt->gross_sale, 2) }}</span>
            </div>

            @if (($receipt->adjusted_price ?? 0) != 0)
                <div class="totals-row">
                    <span>Adjustment</span>
                    <span>-{{ number_format($receipt->adjusted_price, 2) }}</span>
                </div>
            @endif

            {{-- Individual Discount Breakdown --}}
            @php
                $discountBreakdown = [];
                foreach ($receipt->receiptItems as $item) {
                    if ($item->discounts && $item->total_discount != '0.00') {
                        $originalPrice = $item->price ?? ($item->unit_price ?? 0);

                        foreach ($item->discounts as $discount) {
                            $discountName = $discount['name'] ?? 'Discount';
                            $discountType = $discount['type'] ?? 1;
                            $discountValue = $discount['value'] ?? 0;

                            if ($discountType == 1) {
                                $discountAmount = $originalPrice * ($discountValue / 100);
                                $discountAmount = $discountAmount * ($item->quantity ?? 1);
                            } else {
                                $discountAmount = $discountValue * ($item->quantity ?? 1);
                            }

                            if (!isset($discountBreakdown[$discountName])) {
                                $discountBreakdown[$discountName] = 0;
                            }
                            $discountBreakdown[$discountName] += $discountAmount;
                        }
                    }
                }
            @endphp

            @foreach ($discountBreakdown as $discountName => $amount)
                @if ($amount > 0)
                    <div class="totals-row">
                        <span>{{ $discountName }}</span>
                        <span>-{{ number_format($amount, 2) }}</span>
                    </div>
                @endif
            @endforeach

            {{-- Individual Tax Breakdown --}}
            @php
                $taxBreakdown = [];
                foreach ($receipt->receiptItems as $item) {
                    if ($item->taxes && is_array($item->taxes)) {
                        foreach ($item->taxes as $tax) {
                            $taxName = $tax['name'] ?? 'Tax';

                            if (isset($tax['totalTaxAmount'])) {
                                $taxAmount = $tax['totalTaxAmount'];
                            } else {
                                $taxType = $tax['type'] ?? 1;
                                $taxRate = $tax['rate'] ?? ($tax['value'] ?? 0);

                                if ($taxType == 1) {
                                    $taxAmount = ($item->gross_amount * $taxRate) / 100;
                                } else {
                                    $taxAmount = $taxRate * $item->quantity;
                                }
                            }

                            $taxOption = $tax['option'] ?? 1;
                            $displayName = $taxName;
                            if ($taxOption == 2) {
                                $displayName = "$taxName (Included)";
                            }

                            if (!isset($taxBreakdown[$displayName])) {
                                $taxBreakdown[$displayName] = 0;
                            }
                            $taxBreakdown[$displayName] += $taxAmount;
                        }
                    }
                }
            @endphp

            @foreach ($taxBreakdown as $taxName => $amount)
                @if ($amount > 0)
                    <div class="totals-row">
                        <span>{{ $taxName }}</span>
                        <span>{{ number_format($amount, 2) }}</span>
                    </div>
                @endif
            @endforeach
        </div>

        <div class="divider"></div>

        <div class="totals-section">
            <div class="totals-row bold">
                <span>Total</span>
                <span>{{ number_format($receipt->net_sale, 2) }}</span>
            </div>

            <div class="totals-row">
                <span>Rounding</span>
                <span>{{ number_format($receipt->total_cash_rounding, 2) }}</span>
            </div>

            {{-- Cash and Change (only for cash payments) --}}
            @if ($receipt->payment_type && stripos($receipt->payment_type, 'cash') !== false)
                <div class="totals-row">
                    <span>Cash</span>
                    <span>{{ number_format($receipt->cash ?? 0, 2) }}</span>
                </div>

                <div class="totals-row">
                    <span>Change</span>
                    <span>{{ number_format(($receipt->cash ?? 0) - ($receipt->payable_amount ?? 0), 2) }}</span>
                </div>
            @endif
        </div>

        <div class="divider"></div>

        {{-- Grand Total --}}
        <div class="grand-total-row">
            <span>Grand Total (RM)</span>
            <span>{{ number_format($receipt->payable_amount ?? 0, 2) }}</span>
        </div>

        {{-- Split Payment Breakdown --}}
        @if (
            $receipt->split_amount &&
                is_array($receipt->split_amount) &&
                isset($receipt->split_amount['payments']) &&
                count($receipt->split_amount['payments']) > 0)
            <div class="divider"></div>

            <div style="font-size: 12px; color: #374151; margin-bottom: 12px;">
                <p style="font-weight: 600; margin-bottom: 8px; text-align: center;">Payment Breakdown</p>
                <div class="divider"></div>
                @foreach ($receipt->split_amount['payments'] as $payment)
                    <div class="info-row">
                        <span class="label">{{ $loop->iteration }}.
                            {{ $payment['payment_type'] ?? 'Payment' }}</span>
                        <span class="colon">:</span>
                        <span class="value">RM {{ number_format($payment['amount'] ?? 0, 2) }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- E-Invoice QR Code Section --}}
        @if (!empty($receipt->e_invoice_url))
            <div style="text-align: center; margin-bottom: 12px; font-size: 11px;">
                <div style="margin-bottom: 8px;">Please scan the QR code below for LHDN E-Invoice request. E-invoice
                    self request must be made within the current month.</div>
                <div style="margin-bottom: 8px;">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data={{ urlencode($receipt->e_invoice_url) }}"
                        width="100" height="100" alt="E-Invoice QR Code">
                </div>
                <div style="font-size: 10px; word-break: break-all;">{{ $receipt->e_invoice_url }}</div>
            </div>
        @endif

        <div class="footer">
            @if (!empty($receiptSetting?->footer))
                <div>{!! $receiptSetting->footer !!}</div>
            @else
                <div>Thank you!</div>
            @endif

            <div style="margin-top: 8px;">{{ now()->format('d/m/Y h:i A') }}</div>
        </div>

    </div>
</body>

</html>
