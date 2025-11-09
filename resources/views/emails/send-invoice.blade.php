<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Invoice</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
        }

        .email-container {
            max-width: 600px;
            margin: 20px auto;
            background-color: #ffffff;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 300;
        }

        .header p {
            margin: 10px 0 0 0;
            font-size: 16px;
            opacity: 0.9;
        }

        .content {
            padding: 40px 30px;
        }

        .greeting {
            font-size: 18px;
            margin-bottom: 20px;
            color: #2c3e50;
        }

        .message {
            font-size: 16px;
            line-height: 1.8;
            margin-bottom: 25px;
            color: #555;
        }

        .invoice-summary {
            background-color: #f8f9fa;
            border-left: 4px solid #3498db;
            padding: 20px;
            margin: 25px 0;
            border-radius: 5px;
        }

        .invoice-summary h3 {
            margin: 0 0 15px 0;
            color: #2c3e50;
            font-size: 18px;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .summary-item.total {
            font-weight: bold;
            font-size: 18px;
            color: #2c3e50;
            border-top: 2px solid #3498db;
            padding-top: 15px;
            margin-top: 15px;
        }

        .payment-status {
            background-color: #e8f5e9;
            border: 1px solid #c8e6c9;
            border-radius: 5px;
            padding: 15px;
            margin: 25px 0;
            text-align: center;
        }

        .payment-status.paid {
            background-color: #e8f5e9;
            border-color: #c8e6c9;
        }

        .payment-status .icon {
            font-size: 24px;
            margin-bottom: 10px;
        }

        .payment-status p {
            margin: 0;
            color: #2e7d32;
            font-weight: 500;
        }

        .attachment-notice {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 5px;
            padding: 15px;
            margin: 25px 0;
            text-align: center;
        }

        .attachment-notice .icon {
            font-size: 24px;
            margin-bottom: 10px;
        }

        .attachment-notice p {
            margin: 0;
            color: #856404;
            font-weight: 500;
        }

        .important-note {
            background-color: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 15px;
            margin: 25px 0;
            border-radius: 5px;
        }

        .important-note h4 {
            margin: 0 0 10px 0;
            color: #1976d2;
            font-size: 16px;
        }

        .important-note p {
            margin: 0;
            color: #0d47a1;
            font-size: 14px;
        }

        .footer {
            background-color: #f8f9fa;
            padding: 25px 30px;
            text-align: center;
            border-top: 1px solid #dee2e6;
        }

        .footer p {
            margin: 5px 0;
            font-size: 14px;
            color: #6c757d;
        }

        .contact-info {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #dee2e6;
        }

        .contact-info h4 {
            margin: 0 0 10px 0;
            color: #2c3e50;
            font-size: 16px;
        }

        @media (max-width: 600px) {
            .email-container {
                margin: 10px;
                border-radius: 5px;
            }

            .header,
            .content,
            .footer {
                padding: 20px;
            }

            .header h1 {
                font-size: 24px;
            }
        }
    </style>
</head>

<body>
    <div class="email-container">
        <div class="header">
            <h1>Invoice</h1>
            <p>Payment Confirmation & Invoice Details</p>
        </div>

        <div class="content">
            <div class="greeting">
                Dear {{ $receipt->customer_name ?? 'Valued Customer' }},
            </div>

            <div class="message">
                Thank you for your business! We're pleased to provide you with your invoice for the recent transaction.
                Your payment has been successfully processed and your order is confirmed.
            </div>

            <div class="invoice-summary">
                <h3>Invoice Details</h3>
                <div class="summary-item">
                    <span>Invoice Number:</span>
                    <span><strong>{{ $receipt->show_uuid ?? 'N/A' }}</strong></span>
                </div>
                <div class="summary-item">
                    <span>Invoice Date:</span>
                    <span>{{ $receipt->formatted_date }}</span>
                </div>
                <div class="summary-item">
                    <span>Order Type:</span>
                    <span>{{ $receipt->order_option }}</span>
                </div>
                @if($receipt->outlet)
                <div class="summary-item">
                    <span>Location:</span>
                    <span>{{ $receipt->outlet->name }}</span>
                </div>
                @endif
                @if($receipt->staff && $receipt->staff->user)
                <div class="summary-item">
                    <span>Served by:</span>
                    <span>{{ $receipt->staff->user->name }}</span>
                </div>
                @endif
                <div class="summary-item">
                    <span>Payment Method:</span>
                    <span>{{ $receipt->payment_type }}</span>
                </div>
                <div class="summary-item total">
                    <span>Total Amount:</span>
                    <span>RM {{ number_format($receipt->payable_amount ?? 0, 2) }}</span>
                </div>
            </div>

            <div class="payment-status paid">
                <div class="icon">✅</div>
                <p><strong>Payment Status: PAID</strong></p>
                <p>Amount Received: RM {{ number_format($receipt->total_collected ?? 0, 2) }}</p>
            </div>

            <div class="attachment-notice">
                <div class="icon">📋</div>
                <p>Your detailed invoice is attached as a PDF file to this email.</p>
            </div>

            <div class="important-note">
                <h4>Important Information</h4>
                <p>Please keep this invoice for your records. If you need to make any returns or exchanges,
                    you will need to present this invoice along with your receipt.</p>
            </div>

            <div class="message">
                We appreciate your business and trust in our services. If you have any questions about this invoice
                or need any assistance, please don't hesitate to contact our customer service team.
            </div>
        </div>

        <div class="footer">
            <p><strong>Thank you for choosing us!</strong></p>
            <p>This is an automated message. Please do not reply to this email.</p>

            <div class="contact-info">
                <h4>Questions or Concerns?</h4>
                <p>If you have any questions about this invoice or need support, please contact our customer service team.</p>
                <p>We're committed to providing you with excellent service and support.</p>
            </div>
        </div>
    </div>
</body>

</html>