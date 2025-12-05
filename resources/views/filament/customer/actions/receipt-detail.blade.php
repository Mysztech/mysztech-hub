<div class="w-full p-4 pb-8 bg-gray-100 dark:bg-gray-800 relative z-0 shadow-md rounded-b-lg receipt-edge">
    <h1 class="text-4xl font-bold text-center dark:text-white">RM {{ number_format($record->payable_amount ?? 0, 2) }}
    </h1>
    <h6 class="text-sm text-gray-500 dark:text-gray-400 text-center">Total</h6>
    <div class="border-b border-gray-300 dark:border-gray-700 my-4"></div>

    <p class="text-sm text-gray-600 dark:text-gray-300">Order : {{ $record->open_order_name ?? '-' }}</p>
    <p class="text-sm text-gray-600 dark:text-gray-300">Cashier : {{ $record->staff->user->name }}</p>
    <p class="text-sm text-gray-600 dark:text-gray-300">Ordered By : {{ $record->orderedBy->user->name }}</p>
    <p class="text-sm text-gray-600 dark:text-gray-300">POS : {{ $record->pos_device_name ?? '-' }}</p>
    <!-- <p class="text-sm text-gray-600 dark:text-gray-300">Table : {{ $record->table_name ?? '-' }}</p> -->

    <div class="h-px bg-gray-200 dark:bg-gray-700 my-4"></div>

    <p class="text-sm font-bold dark:text-white">{{ $record->order_option }}</p>

    <div class="divide-y divide-gray-300 dark:divide-gray-700 my-4"></div>

    @foreach ($record->receiptItems as $item)
    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>{{ $item->name }}</p>
        <p>
            {{ $item->formatted_quantity }}
            x RM {{ number_format($item->price, 2) }}
        </p>
    </div>
    @if ($item->variants != null)
    <p class="text-xs font-light text-gray-500 dark:text-gray-400 italic">
        {{ $item->variants['name'] }}
    </p>
    @endif
    @if ($item->modifiers != null)
    @foreach ($item->modifiers as $modifier)
    <p class="text-xs font-light text-gray-500 dark:text-gray-400 italic">
        {{ implode(', ', array_map(fn($opt) => $opt['name'], $modifier['modifier_options'])) }}
    </p>
    @endforeach
    @endif
    @if ($item->comment)
    <p class="text-xs font-light text-gray-500 dark:text-gray-400 italic">
        Note: {{ $item->comment }}
    </p>
    @endif
    @endforeach

    <div class="h-px bg-gray-200 dark:bg-gray-700 my-4"></div>

    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>Subtotal</p>
        <p>RM {{ number_format($record->gross_sale, 2) }}</p>
    </div>
    <div class="h-px bg-gray-200 dark:bg-gray-700 my-4"></div>

    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>Discounts</p>
        <p>-RM {{ number_format($record->total_discount, 2) }}</p>
    </div>


    <div class="h-px bg-gray-200 dark:bg-gray-700 my-4"></div>

    <div class="flex justify-between text-sm font-bold dark:text-white">
        <p>Total</p>
        <p>RM {{ number_format($record->net_sale, 2) }}</p>
    </div>

    <div class="h-px bg-gray-200 dark:bg-gray-700 my-4"></div>

    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>Taxes</p>
        <p>RM {{ number_format($record->total_taxes, 2) }}</p>
    </div>

    @if($record->total_included_taxes > 0)
    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>Included Tax</p>
        <p>RM {{ number_format($record->total_included_taxes, 2) }}</p>
    </div>
    @endif

    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>Rounding</p>
        <p>RM {{ number_format($record->total_cash_rounding, 2) }}</p>
    </div>

    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>Adjustments</p>
        <p>-RM {{ number_format($record->adjusted_price, 2) }}</p>
    </div>

    <div class="flex justify-between text-sm font-bold dark:text-white">
        <p>Grand Total</p>
        <p>RM {{ number_format($record->payable_amount ?? 0, 2) }}</p>
    </div>

    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>{{ $record->payment_type }}</p>
        <p>RM {{ number_format($record->total_collected, 2) }}</p>
    </div>

    <div class="h-px bg-gray-200 dark:bg-gray-700 my-4"></div>

    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-300">
        <p>{{ $record->formatted_date }}</p>
        <p>{{ $record->show_uuid ?? '-' }}</p>
    </div>
</div>

<div class="space-y-3">
    <x-filament::input.wrapper class="w-full">
        <x-filament::input type="email" wire:model="customerEmail" placeholder="Email receipt to customer" />
    </x-filament::input.wrapper>

    <div class="grid grid-cols-2 gap-2">
        <x-filament::button icon="heroicon-m-paper-airplane"  wire:click="sendEmail" color="success" size="sm" class="text-white w-full">
            Send Receipt
        </x-filament::button>
        <x-filament::button icon="heroicon-m-document-text" wire:click="sendInvoice" size="sm" class="w-full">
            Send Invoice
        </x-filament::button>
    </div>

    <div class="grid grid-cols-2 gap-2">
        <x-filament::button icon="heroicon-m-eye" wire:click="previewReceipt" size="sm" color="gray" class="w-full">
            Preview Receipt
        </x-filament::button>
        <x-filament::button icon="heroicon-m-eye" wire:click="previewInvoice" size="sm" color="gray" class="w-full">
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