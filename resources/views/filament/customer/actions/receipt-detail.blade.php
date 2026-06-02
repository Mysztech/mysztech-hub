<div class="w-full p-6 pb-8 bg-white dark:bg-gray-800 relative z-0 shadow-md rounded-b-lg receipt-edge">
    {{-- Header Section --}}
    <div class="text-center mb-4">
        <div class="mb-2">
            {{-- Add your logo here if available --}}
            <div class="text-gray-400 dark:text-gray-500 text-xs">
                {{-- Logo placeholder --}}
            </div>
        </div>
        <h2 class="text-lg font-bold dark:text-white">{{ config('app.name', 'Mahiran Cafe') }}</h2>
        <p class="text-xs text-gray-600 dark:text-gray-400">Welcome to {{ config('app.name', 'Mahiran Cafe') }}</p>
    </div>

    @if ($record->show_uuid || $record->formatted_date)
        <div class="border-dotted border-t border-gray-400 dark:border-gray-600 my-3"></div>
    @endif

    {{-- Receipt ID and Date --}}
    <div class="grid grid-cols-2 gap-2 text-xs text-gray-700 dark:text-gray-300 mb-3">
        @if ($record->show_uuid)
            <div>
                <span class="font-semibold">Receipt ID</span>
                <p>{{ $record->show_uuid }}</p>
            </div>
        @endif
        @if ($record->formatted_date)
            <div class="{{ $record->show_uuid ? 'text-right' : '' }}">
                <span class="font-semibold">Date</span>
                <p>{{ $record->formatted_date }}</p>
            </div>
        @endif
    </div>

    @if (
        $record->running_number ||
            $record->pos_device_name ||
            ($record->staff && $record->staff->user && $record->staff->user->name) ||
            ($record->orderedBy && $record->orderedBy->user && $record->orderedBy->user->name) ||
            $record->order_option ||
            $record->payment_type)
        <div class="border-dotted border-t border-gray-400 dark:border-gray-600 my-3"></div>
    @endif

    {{-- Order Details --}}
    <div class="text-xs text-gray-700 dark:text-gray-300 space-y-1 mb-3">
        @if ($record->running_number)
            <div class="flex justify-between">
                <span>Order #</span>
                <span class="font-semibold">{{ $record->running_number }}</span>
            </div>
        @endif
        @if ($record->pos_device_name)
            <div class="flex justify-between">
                <span>Element</span>
                <span class="font-semibold">{{ $record->pos_device_name }}</span>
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
        @if ($record->order_option)
            <div class="flex justify-between">
                <span>Order Option</span>
                <span class="font-semibold">{{ $record->order_option }}</span>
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
            <div class="grid grid-cols-12 gap-1 text-xs text-gray-700 dark:text-gray-300">
                <div class="col-span-6">{{ $item->name }}</div>
                <div class="col-span-2 text-center">{{ $item->formatted_quantity }}</div>
                <div class="col-span-2 text-right">{{ number_format($item->price, 2) }}</div>
                <div class="col-span-2 text-right">{{ number_format($item->price * $item->quantity, 2) }}</div>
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

        @if ($record->total_discount > 0)
            <div class="flex justify-between">
                <span>Opening Sale</span>
                <span>-{{ number_format($record->total_discount, 2) }}</span>
            </div>
        @endif

        @if ($record->total_taxes > 0)
            <div class="flex justify-between">
                <span>Items disc only</span>
                <span>-{{ number_format($record->total_taxes, 2) }}</span>
            </div>
        @endif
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

        <div class="flex justify-between">
            <span>Cash</span>
            <span>{{ number_format($record->total_collected, 2) }}</span>
        </div>

        <div class="flex justify-between">
            <span>Change</span>
            <span>{{ number_format($record->total_collected - $record->payable_amount, 2) }}</span>
        </div>
    </div>

    <div class="border-dotted border-t border-gray-400 dark:border-gray-600 my-3"></div>

    {{-- Grand Total --}}
    <div class="flex justify-between text-sm font-bold dark:text-white mb-4">
        <span>Grand Total (RM)</span>
        <span>{{ number_format($record->payable_amount ?? 0, 2) }}</span>
    </div>

    <div class="text-center mt-4 text-xs text-gray-500 dark:text-gray-400">
        <p>Thank you!</p>
        <p>{{ now()->format('d/m/Y h:i A') }}</p>
    </div>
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
