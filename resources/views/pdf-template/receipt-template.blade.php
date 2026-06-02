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
            border: 1px solid #ddd;
            padding: 20px;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
        }

        .outlet-name {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .receipt-info {
            margin-bottom: 15px;
        }

        .receipt-info div {
            margin-bottom: 3px;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        .items-table th,
        .items-table td {
            padding: 5px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .items-table th {
            background-color: #f5f5f5;
            font-weight: bold;
        }

        .text-right {
            text-align: right;
        }

        .totals {
            border-top: 2px solid #000;
            padding-top: 10px;
            margin-top: 10px;
        }

        .totals div {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
        }

        .grand-total {
            font-weight: bold;
            font-size: 14px;
            border-top: 1px solid #000;
            padding-top: 5px;
            margin-top: 5px;
        }

        .footer {
            text-align: center;
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
            font-size: 10px;
        }
    </style>
</head>

<body>
    <div class="receipt-container">
        <!-- {{-- Placeholder image (always shows at top) --}}
        <div style="text-align: center; margin-bottom: 10px;">
            <img src="https://dummyimage.com/600x400/000/fff" width="100" alt="Placeholder Image">
        </div> -->
        {{-- Logo from Receipt Settings --}}
        @if (!empty($receiptSetting?->emailed_logo))
            @php
                $logoUrl = Storage::disk('receipt')->url($receiptSetting->emailed_logo);
                $logoData = null;
                $logoMime = 'image/png';

                try {
                    // Fetch image content from URL and convert to base64
                    $imageContent = @file_get_contents($logoUrl);

                    if ($imageContent !== false) {
                        $logoData = base64_encode($imageContent);
                        // Detect mime type from content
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
        <div class="header">
            <div class="outlet-name">{{ $receipt->outlet->name ?? 'POS System' }}</div>

            {{-- Optional header line from DB --}}
            @if (!empty($receiptSetting?->header))
                <div style="margin-top: 5px;">
                    {!! $receiptSetting->header !!}
                </div>
            @endif

            <div>RECEIPT</div>
        </div>



        <div class="receipt-info">
            <div><strong>Receipt #:</strong> {{ $receipt->show_uuid ?? $receipt->id }}</div>
            <div><strong>Date:</strong> {{ $receipt->formatted_date }}</div>
            <div><strong>Order:</strong> {{ $receipt->open_order_name ?? '-' }}</div>
            <div><strong>Employee:</strong> {{ $receipt->staff->user->name ?? ($receipt->staff_name ?? 'N/A') }}</div>
            <div><strong>POS:</strong> {{ $receipt->pos_device_name ?? '-' }}</div>
            @if ($receipt->table_name)
                <div> {{ $receipt->table_name }}</div>
            @endif
            @if ($receipt->customer_name)
                <div><strong>Customer:</strong> {{ $receipt->customer_name }}</div>
            @endif
            <div><strong>Order Option:</strong> {{ $receipt->order_option ?? '-' }}</div>
        </div>

        <table class="items-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th class="text-right">Qty x Price</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($receipt->receiptItems as $item)
                    <tr>
                        <td>
                            {{ $item->name ?? $item->item_name }}
                            @if ($item->variants != null)
                                <br><small
                                    style="font-style: italic; color: #666;">{{ $item->variants['name'] }}</small>
                            @endif
                            @if ($item->modifiers != null)
                                @foreach ($item->modifiers as $modifier)
                                    <br><small
                                        style="font-style: italic; color: #666;">{{ implode(', ', array_map(fn($opt) => $opt['name'], $modifier['modifier_options'])) }}</small>
                                @endforeach
                            @endif
                            @if ($item->comment)
                                <br><small style="font-style: italic; color: #666;">Note: {{ $item->comment }}</small>
                            @endif
                        </td>
                        <td class="text-right">
                            {{ $item->formatted_quantity ?? $item->quantity }} x RM
                            {{ number_format($item->price ?? $item->unit_price, 2) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <div>
                <span>Subtotal:</span>
                <span>RM {{ number_format($receipt->gross_sale, 2) }}</span>
            </div>

            @if ($receipt->adjusted_price > 0)
                <div>
                    <span>Adjustment:</span>
                    <span>-RM {{ number_format($receipt->adjusted_price, 2) }}</span>
                </div>
            @endif

            {{-- Individual Discount Breakdown --}}
            @php
                $discountBreakdown = [];
                foreach ($receipt->receiptItems as $item) {
                    if ($item->discounts && is_array($item->discounts)) {
                        foreach ($item->discounts as $discount) {
                            $discountName = $discount['name'] ?? 'Discount';
                            $discountType = $discount['type'] ?? 1;
                            $discountValue = $discount['value'] ?? 0;

                            if ($discountType == 1) {
                                $discountAmount = ($item->gross_amount * $discountValue) / 100;
                            } else {
                                $discountAmount = $discountValue * $item->quantity;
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
                    <div>
                        <span>{{ $discountName }}:</span>
                        <span>-RM {{ number_format($amount, 2) }}</span>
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
                    <div>
                        <span>{{ $taxName }}:</span>
                        <span>RM {{ number_format($amount, 2) }}</span>
                    </div>
                @endif
            @endforeach

            <div style="font-weight: bold; border-top: 1px solid #ddd; padding-top: 5px; margin-top: 5px;">
                <span>Total:</span>
                <span>RM {{ number_format($receipt->net_sale, 2) }}</span>
            </div>

            <div>
                <span>Rounding:</span>
                <span>RM {{ number_format($receipt->total_cash_rounding, 2) }}</span>
            </div>

            {{-- Cash and Change (only for cash payments) --}}
            @if ($receipt->payment_type && stripos($receipt->payment_type, 'cash') !== false)
                <div>
                    <span>Cash:</span>
                    <span>RM {{ number_format($receipt->cash ?? 0, 2) }}</span>
                </div>

                <div>
                    <span>Change:</span>
                    <span>RM {{ number_format(($receipt->cash ?? 0) - ($receipt->payable_amount ?? 0), 2) }}</span>
                </div>
            @endif

            <div class="grand-total">
                <span>Grand Total:</span>
                <span>RM {{ number_format($receipt->payable_amount ?? 0, 2) }}</span>
            </div>

            {{-- Split Payment Breakdown --}}
            @if (
                $receipt->split_amount &&
                    is_array($receipt->split_amount) &&
                    isset($receipt->split_amount['payments']) &&
                    count($receipt->split_amount['payments']) > 0)
                <div style="border-top: 1px solid #ddd; padding-top: 8px; margin-top: 8px;">
                    <div style="font-weight: bold; margin-bottom: 5px;">Split Payment:</div>
                    @foreach ($receipt->split_amount['payments'] as $index => $payment)
                        <div>
                            <span>{{ $index + 1 }}. {{ $payment['payment_type'] ?? 'Payment' }}:</span>
                            <span>RM {{ number_format($payment['amount'] ?? 0, 2) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        @if ($receipt->remarks)
            <div style="margin-top: 15px;">
                <strong>Remarks:</strong> {{ $receipt->remarks }}
            </div>
        @endif

        <div class="footer">
            @if (!empty($receiptSetting?->footer))
                {{-- output HTML stored in DB (use {!! !!} because DB may contain simple HTML) --}}
                <div>{!! $receiptSetting->footer !!}</div>
            @else
                <div>Thank you for your business!</div>
            @endif

            <div>Generated on {{ now()->format('d-m-Y h:i A') }}</div>
        </div>

    </div>
</body>

</html>
