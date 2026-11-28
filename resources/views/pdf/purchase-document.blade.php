<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        body { color: #1f2937; font-family: DejaVu Sans, sans-serif; font-size: 11px; }
        h1 { color: #111827; font-size: 22px; margin: 0 0 4px; }
        h2 { font-size: 13px; margin: 0 0 8px; }
        .muted { color: #6b7280; }
        .header, .details { width: 100%; border-collapse: collapse; }
        .header { border-bottom: 2px solid #111827; margin-bottom: 22px; padding-bottom: 12px; }
        .header td:last-child { text-align: right; vertical-align: top; }
        .details { margin: 0 0 22px; }
        .details td { vertical-align: top; width: 50%; }
        .document-number { font-size: 14px; font-weight: bold; }
        table.lines { width: 100%; border-collapse: collapse; margin-top: 12px; }
        .lines th { background: #f3f4f6; font-size: 10px; text-align: left; text-transform: uppercase; }
        .lines th, .lines td { border: 1px solid #d1d5db; padding: 8px; }
        .number { text-align: right; }
        .notes { border: 1px solid #d1d5db; margin-top: 22px; padding: 10px; }
        .signatures { width: 100%; margin-top: 60px; table-layout: fixed; }
        .signatures td { width: 50%; vertical-align: top; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <h1>{{ $document->company?->name ?? 'Company' }}</h1>
                <div>{{ $document->outlet?->name }}</div>
                <div class="muted">{{ $document->outlet?->address }}</div>
            </td>
            <td>
                <h2>{{ strtoupper($title) }}</h2>
                <div class="document-number">{{ $number }}</div>
                <div class="muted">{{ $date?->format('d M Y, H:i') }}</div>
            </td>
        </tr>
    </table>

    <table class="details">
        <tr>
            <td>
                <strong>Supplier</strong><br>
                {{ $document->supplier?->name }}<br>
                <span class="muted">{{ $document->supplier?->full_address }}</span>
                @if ($title === 'Purchase Order')
                    <div>Phone: {{ $document->supplier?->phone_no ?: '—' }}</div>
                    <div>Email: {{ $document->supplier?->email ?: '—' }}</div>
                @endif
            </td>
            <td>
                <strong>Status</strong><br>
                {{ \Illuminate\Support\Str::headline($status) }}
                @if ($title === 'Purchase Order')
                    <div><strong>Person in charge</strong></div>
                    <div>{{ $document->createdBy?->user?->name ?: '—' }}</div>
                    <div>Phone: {{ $document->createdBy?->user?->phone_no ?: '—' }}</div>
                    <div>Email: {{ $document->createdBy?->user?->email ?: '—' }}</div>
                @endif
            </td>
        </tr>
    </table>

    <table class="lines">
        <thead>
            <tr>
                <th>Item</th>
                @if ($title === 'Purchase Order') <th class="number">Current stock balance</th> @endif
                <th class="number">{{ $title === 'Purchase Order' ? 'Ordered qty' : 'Quantity' }}</th>
                <th class="number">Unit cost</th>
                <th class="number">Total</th>
                @if ($title === 'Purchase Order') <th>Remark</th> @endif
            </tr>
        </thead>
        <tbody>
            @foreach ($lines as $line)
                <tr>
                    <td>{{ $line['name'] }}</td>
                    @if ($title === 'Purchase Order')
                        <td class="number">{{ $line['stock_balance'] === null ? '—' : rtrim(rtrim(number_format((float) $line['stock_balance'], 3), '0'), '.') }}</td>
                    @endif
                    <td class="number">{{ rtrim(rtrim(number_format((float) $line['quantity'], 3), '0'), '.') }}</td>
                    <td class="number">{{ $line['unit_cost'] === null ? '?' : 'RM '.number_format((float) $line['unit_cost'], 2) }}</td>
                    <td class="number">{{ $line['unit_cost'] === null ? '?' : 'RM '.number_format((float) $line['quantity'] * (float) $line['unit_cost'], 2) }}</td>
                    @if ($title === 'Purchase Order') <td>&nbsp;</td> @endif
                </tr>
            @endforeach
        </tbody>
    </table>

    @if (filled($notes))
        <div class="notes">
            <strong>Notes</strong><br>
            {!! nl2br(e($notes)) !!}
        </div>
    @endif
    @if ($title === 'Purchase Order')
        <table class="signatures">
            <tr><td>_________________________<br>Supplier signature / date</td><td>_________________________<br>Person in charge signature / date</td></tr>
        </table>
    @endif
</body>
</html>
