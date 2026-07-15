<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Invoice #{{ $receipt->show_uuid ?? $receipt->id }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 0;
            color: #333;
        }

        .invoice-container {
            max-width: 800px;
            margin: auto;
            padding: 15px;
            background: #fff;
            border: 1px solid #ddd;
        }

        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #004085;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }

        .company-name {
            font-size: 20px;
            font-weight: bold;
            color: #004085;
        }

        .company-details {
            font-size: 12px;
            color: #6c757d;
        }

        .invoice-title {
            text-align: right;
        }

        .invoice-title h1 {
            font-size: 22px;
            margin: 0;
            color: #004085;
        }

        .billing-section {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 15px;
        }

        .billing-info,
        .order-summary {
            flex: 1;
        }

        .billing-info h3,
        .order-summary h3 {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .billing-details,
        .order-details {
            font-size: 12px;
            background: #f8f9fa;
            padding: 8px;
            border-radius: 4px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        table thead {
            background: #f1f3f5;
        }

        table th,
        table td {
            padding: 8px;
            border-bottom: 1px solid #ddd;
            font-size: 12px;
            text-align: left;
        }

        .totals-section {
            margin-top: 15px;
            width: 100%;
        }

        .totals-table {
            width: 100%;
        }

        .totals-table td {
            padding: 6px;
            font-size: 12px;
        }

        .totals-table td:first-child {
            width: 70%;
            text-align: left;
        }

        .totals-table td:last-child {
            width: 30%;
            text-align: right;
        }

        .totals-table .grand-total-row {
            background: #004085;
            color: white;
            font-weight: bold;
        }

        .notes {
            margin-top: 10px;
            font-size: 11px;
            color: #555;
        }

        .footer {
            margin-top: 15px;
            text-align: center;
            font-size: 11px;
            color: #888;
            border-top: 1px solid #ddd;
            padding-top: 8px;
        }
    </style>
</head>

<body>
    <div class="invoice-container">
        <!-- Header -->
        <div class="invoice-header">
            <div>
                <div class="company-name">{{ $receipt->outlet->name ?? 'POS System' }}</div>
                <div class="company-details">
                    Point of Sale System<br>
                    Professional Invoice<br>
                    {{ $receipt->pos_device_name ?? 'POS Terminal' }}
                </div>
            </div>
            <div class="invoice-title">
                <h1>INVOICE</h1>
                <div>Date: {{ $receipt->formatted_date ?? now()->format('d M Y') }}</div>
                <div>No: {{ $receipt->show_uuid ?? $receipt->id }}</div>
            </div>
        </div>

        <!-- Billing Info -->
        <div class="billing-section">
            <div class="billing-info">
                <h3>Bill To:</h3>
                <div class="billing-details">
                    {{ $receipt->customer_name ?? 'Walk-in Customer' }}<br>
                    @if ($receipt->table_name)
                        Table: {{ $receipt->table_name }}<br>
                    @endif
                    Order Type: {{ $receipt->order_option ?? 'Dine In' }}
                </div>
            </div>
            <div class="order-summary">
                <h3>Order Summary:</h3>
                <div class="order-details">
                    Order: {{ $receipt->open_order_name ?? 'N/A' }}<br>
                    Payment: {{ $receipt->payment_type ?? 'Cash' }}<br>
                    Staff: {{ $receipt->staff_name ?? 'N/A' }}
                </div>
            </div>
        </div>

        <!-- Items -->
        <table>
            <thead>
                <tr>
                    <th style="width: 50%">Item & Description</th>
                    <th style="width: 15%">Qty</th>
                    <th style="width: 15%">Unit Price</th>
                    <th style="width: 20%; text-align: right;">Total</th>
                </tr>
            </thead>
            <tbody>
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

                    <tr>
                        <td>
                            <strong>{{ $item->item_name ?? $item->name }}</strong>
                            @if ($item->variants && isset($item->variants['name']))
                                <br><small>Variant: {{ $item->variants['name'] }}</small>
                            @endif
                            @if ($item->modifiers)
                                @foreach ($item->modifiers as $modifier)
                                    @if (isset($modifier['modifier_options']))
                                        @foreach ($modifier['modifier_options'] as $option)
                                            <br><small>+ {{ $option['name'] }}</small>
                                        @endforeach
                                    @endif
                                @endforeach
                            @endif
                            @if ($item->comment)
                                <br><small><em>Note: {{ $item->comment }}</em></small>
                            @endif
                            @if ($item->discounts && $item->total_discount != '0.00')
                                @foreach ($item->discounts as $discount)
                                    @php
                                        $discountName = $discount['name'] ?? 'Discount';
                                        $discountValue = $discount['value'] ?? 0;
                                        $discountType = $discount['type'] ?? 1;

                                        if ($discountType == 1) {
                                            $discountAmount = $originalPrice * ($discountValue / 100);
                                            $discountDisplay =
                                                $discountName .
                                                ', -RM ' .
                                                number_format($discountAmount * ($item->quantity ?? 1), 2);
                                        } else {
                                            $discountDisplay =
                                                $discountName .
                                                ', -RM ' .
                                                number_format($discountValue * ($item->quantity ?? 1), 2);
                                        }
                                    @endphp
                                    <br><small style="color: #16a34a;"><em>{{ $discountDisplay }}</em></small>
                                @endforeach
                            @endif
                        </td>
                        <td>{{ $item->formatted_quantity ?? $item->quantity }}</td>
                        <td>
                            @if ($item->discounts && $item->total_discount != '0.00' && count($item->discounts) > 0)
                                <span style="text-decoration: line-through; color: #9ca3af;">RM
                                    {{ number_format($originalPrice, 2) }}</span><br>
                                <span style="color: #16a34a; font-weight: bold;">RM
                                    {{ number_format($discountedPrice, 2) }}</span>
                            @else
                                RM {{ number_format($item->unit_price ?? ($item->price ?? 0), 2) }}
                            @endif
                        </td>
                        <td style="text-align: right;">
                            @if ($item->discounts && $item->total_discount != '0.00' && count($item->discounts) > 0)
                                <span style="text-decoration: line-through; color: #9ca3af;">RM
                                    {{ number_format($originalPrice * ($item->quantity ?? 1), 2) }}</span><br>
                                <span style="color: #16a34a; font-weight: bold;">RM
                                    {{ number_format($discountedPrice * ($item->quantity ?? 1), 2) }}</span>
                            @else
                                RM
                                {{ number_format($item->gross_amount ?? ($item->price ?? ($item->unit_price ?? 0)) * ($item->quantity ?? 1), 2) }}
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Totals -->
        <div class="totals-section">
            <table class="totals-table">
                <tr>
                    <td>Gross Sale</td>
                    <td style="text-align: right;">RM {{ number_format($receipt->gross_sale, 2) }}</td>
                </tr>
                @if (($receipt->adjusted_price ?? 0) != 0)
                    <tr>
                        <td>Adjustment</td>
                        <td style="text-align: right;">-RM {{ number_format($receipt->adjusted_price, 2) }}</td>
                    </tr>
                @endif

                {{-- Individual Discount Breakdown --}}
                @php
                    $discountBreakdown = [];
                    foreach ($receipt->receiptItems as $item) {
                        if ($item->discounts && $item->total_discount != '0.00') {
                            $originalPrice = $item->price ?? ($item->unit_price ?? 0);
                            $discountedPrice = $originalPrice;

                            foreach ($item->discounts as $discount) {
                                $discountName = $discount['name'] ?? 'Discount';
                                $discountValue = $discount['value'] ?? 0;
                                $discountType = $discount['type'] ?? 1;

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
                        <tr>
                            <td>{{ $discountName }}</td>
                            <td style="text-align: right;">-{{ number_format($amount, 2) }}</td>
                        </tr>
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
                        <tr>
                            <td>{{ $taxName }}</td>
                            <td style="text-align: right;">RM {{ number_format($amount, 2) }}</td>
                        </tr>
                    @endif
                @endforeach

                <tr>
                    <td><strong>Total</strong></td>
                    <td style="text-align: right;"><strong>RM {{ number_format($receipt->net_sale, 2) }}</strong></td>
                </tr>
                @if ($receipt->total_cash_rounding != 0)
                    <tr>
                        <td>Cash Rounding</td>
                        <td style="text-align: right;">RM {{ number_format($receipt->total_cash_rounding, 2) }}</td>
                    </tr>
                @endif
                <tr class="grand-total-row">
                    <td>Grand Total</td>
                    <td style="text-align: right;">RM {{ number_format($receipt->payable_amount, 2) }}</td>
                </tr>

                {{-- Split Payment Breakdown --}}
                @if (
                    $receipt->split_amount &&
                        is_array($receipt->split_amount) &&
                        isset($receipt->split_amount['payments']) &&
                        count($receipt->split_amount['payments']) > 0)
                    <tr>
                        <td colspan="2" style="padding-top: 15px; border-top: 2px solid #ddd;">
                            <strong>Split Payment:</strong>
                        </td>
                    </tr>
                    @foreach ($receipt->split_amount['payments'] as $index => $payment)
                        <tr>
                            <td>{{ $index + 1 }}. {{ $payment['payment_type'] ?? 'Payment' }}</td>
                            <td style="text-align: right;">RM {{ number_format($payment['amount'] ?? 0, 2) }}</td>
                        </tr>
                    @endforeach
                @endif
            </table>
        </div>

        <!-- Payment Info -->
        @if ($receipt->payment_type && stripos($receipt->payment_type, 'cash') !== false && $receipt->cash > 0)
            <div class="billing-section" style="margin-top: 20px;">
                <div class="billing-info">
                    <h3>Payment Information:</h3>
                    <div class="billing-details">
                        Payment Method: {{ $receipt->payment_type }}<br>
                        Cash Received: RM {{ number_format($receipt->cash, 2) }}<br>
                        Change: RM {{ number_format(($receipt->cash ?? 0) - ($receipt->payable_amount ?? 0), 2) }}
                    </div>
                </div>
                <div class="order-summary">
                    <h3>Order Details:</h3>
                    <div class="order-details">
                        Total Items: {{ $receipt->receiptItems->count() }}<br>
                        Total Quantity: {{ $receipt->receiptItems->sum('quantity') }}<br>
                        Order Status: Completed
                    </div>
                </div>
            </div>
        @endif

        <!-- Notes -->
        @if ($receipt->remarks)
            <div class="notes">
                <strong>Notes:</strong> {{ $receipt->remarks }}
            </div>
        @endif

        <!-- Footer -->
        <div class="footer">
            Thank you for your business!<br>
            This is a computer-generated invoice and does not require a signature.
        </div>
    </div>
</body>

</html>
