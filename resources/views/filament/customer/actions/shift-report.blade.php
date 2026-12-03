<div class="w-full p-4 pb-8 bg-gray-100 dark:bg-gray-800 relative z-0 shadow-md rounded-b-lg receipt-edge">

    <p class="text-sm text-gray-600 dark:text-gray-300">Store : {{ $record->outlet->name ?? '-' }}</p>
    <p class="text-sm text-gray-600 dark:text-gray-300">POS : {{ $record->posDevice->name ?? '-' }}</p>
    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>Shift opened: {{ $record->openedBy?->user?->name }}</p>
        <p class="text-end">{{ $record->formatted_created_at }}</p>
    </div>
    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>Shift closed: {{ $record->closedBy?->user?->name ?? '-' }}</p>
        <p class="text-end">{{ $record->formatted_closed_at }}</p>
    </div>

    <div class="border-b border-gray-300 dark:border-gray-700 my-4"></div>

    <p class="text-sm font-bold my-2 dark:text-white"><b>Cash Drawer</b></p>
    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>Starting cash</p>
        <p>RM{{ $record->starting_cash ?? 0.0 }}</p>
    </div>
    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>Cash payments</p>
        <p>RM{{ $record->cash_payments ?? 0.0 }}</p>
    </div>
    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>Cash refunds</p>
        <p>RM{{ $record->cash_refunds ?? 0.0 }}</p>
    </div>
    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>Paid in</p>
        <p>RM{{ $record->total_paid_in ?? 0.0 }}</p>
    </div>
    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>Paid out</p>
        <p>RM{{ $record->total_paid_out ?? 0.0 }}</p>
    </div>
    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>Safe drop</p>
        <p>RM{{ $record->total_safe_drop ?? 0.0 }}</p>
    </div>
    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>Expected cash amount</p>
        <p>RM{{ $record->expected_cash ?? 0.0 }}</p>
    </div>
    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>Actual cash amount</p>
        <p>RM{{ $record->actual_cash ?? 0.0 }}</p>
    </div>
    <div class="flex justify-between text-sm font-bold">
        <p><b>Difference</b></p>
        <p><b>RM{{ $record->short_cash ?? 0.0 }}</b></p>
    </div>
    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>Total roundings</p>
        <p>RM{{ number_format($record->total_cash_rounding ?? 0, 2) }}</p>
    </div>


    @if ($record->sales_summary_json != null)
    <div class="border-b border-gray-300 dark:border-gray-700 my-4"></div>
    <p class="text-sm font-bold my-2 dark:text-white"><b>Sales Summary</b></p>
    <div class="flex justify-between text-sm font-bold">
        <p><b>Gross sales</b></p>
        <p><b>RM{{ number_format($record->sales_summary_json['gross_sales'] ?? 0, 2) }}</b></p>
    </div>
    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>Refunds</p>
        <p>RM{{ number_format($record->sales_summary_json['refunds'] ?? 0, 2) }}</p>
    </div>
    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>Discounts</p>
        <p>RM{{ number_format($record->sales_summary_json['discounts'] ?? 0, 2) }}</p>
    </div>
    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>Adjustments</p>
        <p>RM{{ number_format($record->sales_summary_json['adjustment'] ?? 0, 2) }}</p>
    </div>
    <div class="flex justify-between text-sm font-bold">
        <p><b>Net sales</b></p>
        <p><b>RM{{ number_format($record->sales_summary_json['net_sales'] ?? 0, 2) }}</b></p>
    </div>
    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>Taxes</p>
        <p>RM{{ number_format($record->sales_summary_json['taxes'] ?? 0, 2) }}</p>
    </div>
    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>Rounding</p>
        <p>RM{{ number_format($record->sales_summary_json['rounding'] ?? 0, 2) }}</p>
    </div>
    @if ($record->sales_summary_json['payment_type'] != null)

    @foreach ($record->sales_summary_json['payment_type'] as $val)
    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>{{ $val['paymentTypeName'] }}</p>
        <p>RM{{ number_format($val['amount'], 2) }}</p>
    </div>
    @endforeach
    @endif
    @endif

    @if ($record->cashManagements()->count() > 0)
    <?php
    $cms = $record->cashManagements()->orderBy('created_at', 'asc')->get()->each->append('type_label')->toArray();
    ?>
    <div class="border-b border-gray-300 dark:border-gray-700 my-4"></div>
    <p class="text-sm font-bold my-2 dark:text-white"><b>Pay In / Pay Out</b></p>
    @foreach ($cms as $cm)
    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>{{ $cm['created_at'] }} — {{ $cm['type_label'] }} @if($cm['cancelled_at']) (CANCELLED) @endif</p>
        <p>{{ $cm['type_label'] == 'Pay In' ? '+' : '-' }} RM{{ number_format($cm['amount'], 2) }}</p>
    </div>
    @if ($cm['comment'] != null)
    <p class="text-end text-xs text-gray-600 dark:text-gray-300">{{ $cm['comment'] }}</p>
    @endif
    @endforeach
    @endif
</div>

<style>
    .receipt-edge {
        --mask: conic-gradient(from -45deg at bottom, #0000, #000 1deg 89deg, #0000 90deg) 50%/30px 100%;
        -webkit-mask: var(--mask);
        mask: var(--mask);
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    }

    .dark .receipt-edge {
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3), 0 2px 4px -1px rgba(0, 0, 0, 0.18);
    }
</style>
