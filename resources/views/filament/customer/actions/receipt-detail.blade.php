<div class="w-full p-6 pb-8 bg-white dark:bg-gray-800 relative z-0 shadow-md rounded-b-lg receipt-edge">
    {{-- Grand Total Header --}}
    <div class="text-center mb-4">
        <h1 class="text-4xl font-bold dark:text-white">RM {{ number_format($record->payable_amount ?? 0, 2) }}</h1>
        <h6 class="text-sm text-gray-500 dark:text-gray-400">Grand Total</h6>
    </div>

    <div class="border-dotted border-t border-gray-400 dark:border-gray-600 my-3"></div>

    {{-- Receipt ID and Date Section --}}
    <div class="text-xs text-gray-700 dark:text-gray-300 space-y-2 mb-3">
        @if ($record->show_uuid)
            <div class="flex justify-between">
                <span>Receipt ID</span>
                <span class="font-semibold">{{ $record->show_uuid }}</span>
            </div>
        @endif
        @if ($record->formatted_date)
            <div class="flex justify-between">
                <span>Date</span>
                <span class="font-semibold">{{ $record->formatted_date }}</span>
            </div>
        @endif
    </div>

    <div class="border-dotted border-t border-gray-400 dark:border-gray-600 my-3"></div>

    {{-- Order Details --}}
    <div class="text-xs text-gray-700 dark:text-gray-300 space-y-2 mb-3">
        @if ($record->running_number)
            <div class="flex justify-between">
                <span>Order #</span>
                <span class="font-semibold">{{ $record->running_number }}</span>
            </div>
        @endif
        @if ($record->remarks)
            <div class="flex justify-between">
                <span>Remarks</span>
                <span class="font-semibold">{{ $record->remarks }}</span>
            </div>
        @endif
        @if (filled($record->receipt_note))
            <div class="flex justify-between gap-4">
                <span>Receipt Note</span>
                <span class="font-semibold whitespace-pre-wrap">{{ $record->receipt_note }}</span>
            </div>
        @endif
        @if ($record->staff && $record->staff->user && $record->staff->user->name)
            <div class="flex justify-between">
                <span>Cashier</span>
                <span class="font-semibold">{{ $record->staff->user->name }}</span>
            </div>
        @endif
        @if ($record->orderedBy && $record->orderedBy->user && $record->orderedBy->user->name)
            <div class="flex justify-between">
                <span>Ordered By</span>
                <span class="font-semibold">{{ $record->orderedBy->user->name }}</span>
            </div>
        @endif
        @if ($record->customer_name)
            <div class="flex justify-between">
                <span>Customer</span>
                <span class="font-semibold">{{ $record->customer_name }}</span>
            </div>
        @endif
        @if ($record->order_option)
            <div class="flex justify-between">
                <span>Order Option</span>
                <span class="font-semibold">{{ $record->order_option }}</span>
            </div>
        @endif
        @if ($record->table_name)
            <div class="flex justify-between">
                <span>Element</span>
                <span class="font-semibold">{{ $record->table_name }}</span>
            </div>
        @endif
        @if ($record->payment_type)
            <div class="flex justify-between">
                <span>Payment Type</span>
                <span class="font-semibold">{{ $record->payment_type }}</span>
            </div>
        @endif
    </div>

    <div class="border-dotted border-t border-gray-400 dark:border-gray-600 my-3"></div>

    {{-- Items Header --}}
    <div class="grid grid-cols-12 gap-1 text-xs font-bold text-gray-700 dark:text-gray-300 mb-2">
        <div class="col-span-6">Item Name</div>
        <div class="col-span-2 text-center">Qty</div>
        <div class="col-span-2 text-right">Price</div>
        <div class="col-span-2 text-right">Total</div>
    </div>

    <div class="border-dotted border-t border-gray-400 dark:border-gray-600 mb-2"></div>

    {{-- Items List --}}
    @foreach ($record->receiptItems as $item)
        <div class="mb-2">
            @php
                // Calculate original price before discount
                $originalPrice = $item->price;
                $discountedPrice = $originalPrice;
                // @dd($item->discounts, $item);
                if ($item->discounts && $item->total_discount != '0.00') {
                    // Reconstruct original price by reversing discounts
                    foreach ($item->discounts as $discount) {
                        $discountType = $discount['type'] ?? 1;
                        $discountValue = $discount['value'] ?? 0;

                        if ($discountType == 1) {
                            // Percentage discount
                            $discountAmount = $originalPrice * ($discountValue / 100);
                        } else {
                            // Fixed amount discount per unit
                            $discountAmount = $discountValue;
                        }
                        $discountedPrice -= $discountAmount;
                    }
                }
            @endphp

            <div class="grid grid-cols-12 gap-1 text-xs text-gray-700 dark:text-gray-300">
                <div class="col-span-6">{{ $item->name }}</div>
                <div class="col-span-2 text-center">{{ $item->formatted_quantity }}</div>
                <div class="col-span-2 text-right">
                    @if ($item->discounts && $item->total_discount != '0.00' && count($item->discounts) > 0)
                        <span
                            class="line-through text-gray-500 dark:text-gray-500">{{ number_format($originalPrice, 2) }}</span><br>
                        <span
                            class="text-green-600 dark:text-green-400 font-semibold">{{ number_format($discountedPrice, 2) }}</span>
                    @else
                        {{ number_format($item->price, 2) }}
                    @endif
                </div>
                <div class="col-span-2 text-right">
                    @if ($item->discounts && $item->total_discount != '0.00' && count($item->discounts) > 0)
                        <span
                            class="line-through text-gray-500 dark:text-gray-500">{{ number_format($originalPrice * $item->quantity, 2) }}</span><br>
                        <span
                            class="text-green-600 dark:text-green-400 font-semibold">{{ number_format($discountedPrice * $item->quantity, 2) }}</span>
                    @else
                        {{ number_format($item->price * $item->quantity, 2) }}
                    @endif
                </div>
            </div>

            {{-- Variants --}}
            @if ($item->variants != null)
                <p class="text-xs text-gray-500 dark:text-gray-400 italic pl-1">
                    {{ $item->variants['name'] }}
                </p>
            @endif

            {{-- Modifiers --}}
            @if ($item->modifiers != null)
                @foreach ($item->modifiers as $modifier)
                    <p class="text-xs text-gray-500 dark:text-gray-400 italic pl-1">
                        Add On {{ $modifier['name'] }}:
                        {{ implode(', ', array_map(fn($opt) => $opt['name'], $modifier['modifier_options'])) }}
                    </p>
                @endforeach
            @endif

            {{-- Comment --}}
            @if ($item->comment)
                <p class="text-xs text-gray-500 dark:text-gray-400 italic pl-1">
                    Note: {{ $item->comment }}
                </p>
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
                    <p class="text-xs text-gray-500 dark:text-gray-400 italic pl-1">
                        ({{ $discountDisplay }})
                    </p>
                @endforeach
            @endif
        </div>
    @endforeach

    <div class="border-dotted border-t border-gray-400 dark:border-gray-600 my-3"></div>

    {{-- Totals Section --}}
    <div class="text-xs text-gray-700 dark:text-gray-300 space-y-1">
        <div class="flex justify-between">
            <span>Subtotal</span>
            <span>{{ number_format($record->gross_sale, 2) }}</span>
        </div>

        @if ($record->adjusted_price > 0)
            <div class="flex justify-between">
                <span>Adjustment</span>
                <span>-{{ number_format($record->adjusted_price, 2) }}</span>
            </div>
        @endif

        {{-- Individual Discount Breakdown - matching Flutter logic --}}
        @php
            $discountBreakdown = [];

            foreach ($record->receiptItems as $item) {
                if ($item->discounts && $item->total_discount != '0.00') {
                    $originalPrice = $item->price;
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
                <div class="flex justify-between">
                    <span>{{ $discountName }}</span>
                    <span>-{{ number_format($amount, 2) }}</span>
                </div>
            @endif
        @endforeach

        {{-- Individual Tax Breakdown - matching Flutter logic --}}
        @php
            $taxBreakdown = [];
            foreach ($record->receiptItems as $item) {
                if ($item->taxes && is_array($item->taxes)) {
                    foreach ($item->taxes as $tax) {
                        $taxName = $tax['name'] ?? 'Tax';

                        // Use totalTaxAmount if available, otherwise calculate
                        if (isset($tax['totalTaxAmount'])) {
                            $taxAmount = $tax['totalTaxAmount'];
                        } else {
                            $taxType = $tax['type'] ?? 1; // 1 = percentage, 2 = fixed
                            $taxRate = $tax['rate'] ?? ($tax['value'] ?? 0); // Try 'rate' first, fallback to 'value'

                            // Calculate the actual tax amount
                            if ($taxType == 1) {
                                // Percentage tax
                                $taxAmount = ($item->gross_amount * $taxRate) / 100;
                            } else {
                                // Fixed amount tax
                                $taxAmount = $taxRate * $item->quantity;
                            }
                        }

                        $taxOption = $tax['option'] ?? 1; // 1 = Excluded, 2 = Included

                        // Format tax name based on option (matching Flutter logic)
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
                <div class="flex justify-between">
                    <span>{{ $taxName }}</span>
                    <span>{{ number_format($amount, 2) }}</span>
                </div>
            @endif
        @endforeach
    </div>

    <div class="border-dotted border-t border-gray-400 dark:border-gray-600 my-3"></div>

    <div class="text-xs text-gray-700 dark:text-gray-300 space-y-1">
        <div class="flex justify-between font-bold">
            <span>Total</span>
            <span>{{ number_format($record->net_sale, 2) }}</span>
        </div>

        <div class="flex justify-between">
            <span>Rounding</span>
            <span>{{ number_format($record->total_cash_rounding, 2) }}</span>
        </div>

        {{-- Cash and Change (only for cash payments) - matching Flutter logic --}}
        @if ($record->payment_type && stripos($record->payment_type, 'cash') !== false)
            <div class="flex justify-between">
                <span>Cash</span>
                <span>{{ number_format($record->cash ?? 0, 2) }}</span>
            </div>

            <div class="flex justify-between">
                <span>Change</span>
                <span>{{ number_format(($record->cash ?? 0) - ($record->payable_amount ?? 0), 2) }}</span>
            </div>
        @endif
    </div>

    <div class="border-dotted border-t border-gray-400 dark:border-gray-600 my-3"></div>

    {{-- Grand Total --}}
    <div class="flex justify-between text-sm font-bold dark:text-white mb-4">
        <span>Grand Total (RM)</span>
        <span>{{ number_format($record->payable_amount ?? 0, 2) }}</span>
    </div>

    {{-- Split Payment Breakdown --}}
    @if (
        $record->split_amount &&
            is_array($record->split_amount) &&
            isset($record->split_amount['payments']) &&
            count($record->split_amount['payments']) > 0)
        <div class="border-dotted border-t border-gray-400 dark:border-gray-600 my-3"></div>

        <div class="text-xs text-gray-700 dark:text-gray-300 mb-3">
            <p class="font-semibold mb-2">Split Payment:</p>
            @foreach ($record->split_amount['payments'] as $payment)
                <div class="flex items-center mb-2">
                    <div
                        class="w-5 h-5 bg-blue-100 dark:bg-blue-900 rounded-full flex items-center justify-center mr-2">
                        <span
                            class="text-xs font-semibold text-blue-700 dark:text-blue-300">{{ $loop->iteration }}</span>
                    </div>
                    <span class="flex-1">{{ $payment['payment_type'] ?? 'Payment' }}</span>
                    <span class="font-semibold">{{ number_format($payment['amount'] ?? 0, 2) }}</span>
                </div>
            @endforeach
        </div>
    @endif


</div>

<div class="space-y-3">
    <x-filament::input.wrapper class="w-full">
        <x-filament::input type="email" wire:model="customerEmail" placeholder="Email receipt to customer" />
    </x-filament::input.wrapper>

    <div class="grid grid-cols-2 gap-2">
        <x-filament::button icon="heroicon-m-paper-airplane" wire:click="sendEmail" color="success" size="sm"
            class="text-white w-full">
            Send Receipt
        </x-filament::button>
        <x-filament::button icon="heroicon-m-document-text" wire:click="sendInvoice" size="sm" class="w-full">
            Send Invoice
        </x-filament::button>
    </div>

    <div class="grid grid-cols-2 gap-2">
        <x-filament::button icon="heroicon-m-eye" wire:click="previewReceipt" size="sm" color="gray"
            class="w-full">
            Preview Receipt
        </x-filament::button>
        <x-filament::button icon="heroicon-m-eye" wire:click="previewInvoice" size="sm" color="gray"
            class="w-full">
            Preview Invoice
        </x-filament::button>
    </div>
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
