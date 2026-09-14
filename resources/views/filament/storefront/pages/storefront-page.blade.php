<x-filament-panels::page>
    @if(!$setting)
        <x-filament::section>
            <div class="text-center py-12">
                <p class="text-gray-500">Storefront not found.</p>
            </div>
        </x-filament::section>
    @else
        <div class="max-w-7xl mx-auto pb-32 lg:pb-12 w-full">

            <!-- Storefront header -->
            <header class="mb-6 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm sm:rounded-3xl dark:border-gray-800 dark:bg-gray-900">
                <div class="relative overflow-hidden bg-primary-600 px-5 py-5 text-white sm:px-6 sm:py-7 lg:px-10 lg:py-9">
                    <div class="absolute -right-12 -top-20 h-56 w-56 rounded-full bg-white/10"></div>
                    <div class="absolute -bottom-28 right-24 h-56 w-56 rounded-full bg-black/5"></div>

                    <div class="relative">
                        <div class="min-w-0">
                            <p class="mb-1 text-xs font-semibold uppercase tracking-[0.16em] text-white/75 sm:mb-2 sm:text-sm">Order online</p>
                            <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl lg:text-4xl">{{ $setting->outlet->name }}</h1>
                        </div>
                    </div>
                </div>

                <div class="grid gap-4 px-5 py-4 sm:px-6 sm:py-5 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center lg:px-10">
                    <div class="flex items-start gap-3 text-gray-600 dark:text-gray-300">
                        <x-filament::icon icon="heroicon-o-map-pin" class="mt-0.5 h-5 w-5 shrink-0 text-primary-600 dark:text-primary-400" />
                        <p class="text-sm leading-6 lg:text-base">{{ $setting->outlet->description ?? $setting->outlet->full_address }}</p>
                    </div>

                    @if(!$setting->accepting_orders)
                        <div class="inline-flex items-center gap-2 rounded-xl bg-warning-50 px-3 py-2 text-sm font-medium text-warning-800 ring-1 ring-inset ring-warning-200 dark:bg-warning-500/10 dark:text-warning-300 dark:ring-warning-500/20">
                            <x-filament::icon icon="heroicon-o-exclamation-triangle" class="h-5 w-5" />
                            Ordering is unavailable right now.
                        </div>
                    @else
                        <div class="grid grid-cols-3 divide-x divide-primary-100 dark:divide-primary-500/20">
                            <div class="flex flex-col items-center px-2 text-center">
                                <x-filament::icon icon="heroicon-o-shopping-bag" class="h-5 w-5 text-primary-600 dark:text-primary-400" />
                                <span class="mt-1 text-xs font-semibold text-gray-900 dark:text-white">Add to cart</span>
                            </div>
                            <div class="flex flex-col items-center px-2 text-center">
                                <x-filament::icon icon="heroicon-o-credit-card" class="h-5 w-5 text-primary-600 dark:text-primary-400" />
                                <span class="mt-1 text-xs font-semibold text-gray-900 dark:text-white">Pay</span>
                            </div>
                            <div class="flex flex-col items-center px-2 text-center">
                                <x-filament::icon icon="heroicon-o-building-storefront" class="h-5 w-5 text-primary-600 dark:text-primary-400" />
                                <span class="mt-1 text-xs font-semibold text-gray-900 dark:text-white">Collect order</span>
                            </div>
                        </div>
                    @endif
                </div>
            </header>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

                <!-- Left Column: Menu -->
                <div
                    class="lg:col-span-8 xl:col-span-8"
                    x-data="{
                        activeCategory: 'all-items',
                        observer: null,
                        init() {
                            this.observer = new IntersectionObserver((entries) => {
                                const visibleSections = entries
                                    .filter((entry) => entry.isIntersecting)
                                    .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top)

                                if (visibleSections.length) {
                                    this.activeCategory = visibleSections[0].target.dataset.categoryId
                                }
                            }, {
                                rootMargin: '-20% 0px -65% 0px',
                                threshold: 0,
                            })

                            this.$root.querySelectorAll('[data-category-id]').forEach((section) => this.observer.observe(section))
                        },
                        destroy() {
                            this.observer?.disconnect()
                        },
                    }"
                >

                    <!-- Category Tabs -->
                    <div class="sticky top-0 z-30 bg-gray-50/90 dark:bg-gray-950/90 backdrop-blur-md py-4 border-b border-gray-200 dark:border-gray-800 -mx-4 px-4 sm:mx-0 sm:px-0 sm:-mx-0 sm:rounded-t-2xl mb-8 overflow-x-auto whitespace-nowrap hide-scrollbar shadow-sm">
                        <div class="flex gap-2">
                            <button
                                type="button"
                                x-on:click="activeCategory = 'all-items'; window.scrollTo({ top: 0, behavior: 'smooth' })"
                                class="rounded-full px-5 py-2 text-sm font-bold shadow-sm transition"
                                :class="activeCategory === 'all-items'
                                    ? 'bg-primary-600 text-white hover:bg-primary-700'
                                    : 'bg-white text-gray-700 hover:border-primary-500 hover:text-primary-600 dark:bg-gray-800 dark:text-gray-300'"
                            >
                                All Items
                            </button>
                            @foreach($groupedMenu as $categoryName => $items)
                                <button
                                    type="button"
                                    x-on:click="activeCategory = '{{ Str::slug($categoryName) }}'; document.getElementById('category-{{ Str::slug($categoryName) }}').scrollIntoView({ behavior: 'smooth', block: 'start' })"
                                    class="rounded-full border px-5 py-2 text-sm font-medium shadow-sm transition"
                                    :class="activeCategory === '{{ Str::slug($categoryName) }}'
                                        ? 'border-primary-600 bg-primary-600 text-white hover:bg-primary-700'
                                        : 'border-gray-200 bg-white text-gray-700 hover:border-primary-500 hover:text-primary-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300'"
                                >
                                    {{ $categoryName }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-12">

                    @forelse($groupedMenu as $categoryName => $items)
                        <div
                            id="category-{{ Str::slug($categoryName) }}"
                            data-category-id="{{ Str::slug($categoryName) }}"
                            class="scroll-mt-40"
                        >
                            <h2 class="text-2xl font-bold mb-6 text-gray-900 dark:text-white border-b border-gray-200 dark:border-gray-800 pb-2">
                                {{ $categoryName }}
                            </h2>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 lg:gap-6">
                                @foreach($items as $item)
                                    <!-- Product Card -->
                                    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl overflow-hidden hover:shadow-lg hover:-translate-y-1 transition duration-300 flex flex-col h-full group">
                                        @if($item['image_url'])
                                            <div class="relative w-full h-48 bg-gray-100 dark:bg-gray-800 overflow-hidden">
                                                <img src="{{ $item['image_url'] }}" alt="{{ $item['name'] }}" class="w-full h-full object-cover transition duration-500 group-hover:scale-105">
                                            </div>
                                        @endif

                                        <div class="p-5 flex flex-col flex-grow">
                                            <div class="flex justify-between items-start gap-3 mb-2">
                                                <h3 class="font-bold text-lg leading-snug text-gray-900 dark:text-white">{{ $item['name'] }}</h3>
                                                <span class="font-semibold text-primary-600 bg-primary-50 dark:bg-primary-500/10 dark:text-primary-400 px-2 py-1 rounded-md text-sm whitespace-nowrap">RM {{ number_format($item['price'], 2) }}</span>
                                            </div>

                                            @if($item['description'])
                                                <p class="text-sm text-gray-500 dark:text-gray-400 line-clamp-2 mb-4">{{ $item['description'] }}</p>
                                            @endif

                                            <div class="mt-auto pt-4">
                                                <x-filament::button
                                                    class="w-full"
                                                    color="primary"
                                                    wire:click="addToCart('{{ $item['id'] }}')"
                                                    :disabled="!$setting->accepting_orders"
                                                >
                                                    Add
                                                </x-filament::button>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-20 bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800">
                            <x-filament::icon icon="heroicon-o-archive-box-x-mark" class="w-16 h-16 mx-auto text-gray-300 mb-4" />
                            <h3 class="text-xl font-bold text-gray-900 dark:text-white">No items available</h3>
                            <p class="text-gray-500 mt-2">There are currently no items available to order.</p>
                        </div>
                    @endforelse
                    </div>
                </div>

                <!-- Right Column: Cart & Checkout -->
                <div id="mobile-cart-section" class="lg:col-span-4 xl:col-span-4 sticky top-24 z-10 scroll-mt-24">
                    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl shadow-sm overflow-hidden flex flex-col">

                        <div class="p-6 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/50 flex items-center gap-3">
                            <div class="bg-primary-100 text-primary-600 p-2 rounded-xl">
                                <x-filament::icon icon="heroicon-o-shopping-bag" class="w-6 h-6" />
                            </div>
                            <h3 class="text-xl font-bold">Your Order</h3>
                        </div>

                        <div class="p-6">
                            @if(empty($cart))
                                <div class="text-center py-10 flex flex-col items-center">
                                    <div class="bg-gray-100 dark:bg-gray-800 p-4 rounded-full mb-4">
                                        <x-filament::icon icon="heroicon-o-shopping-cart" class="w-8 h-8 text-gray-400" />
                                    </div>
                                    <p class="text-gray-500 font-medium">Your cart is empty</p>
                                </div>
                            @else
                                <div class="space-y-4 mb-6 max-h-[40vh] overflow-y-auto pr-2 custom-scrollbar">
                                    @foreach($cart as $index => $cartItem)
                                        @php
                                            $menuItem = $menu->firstWhere('id', $cartItem['item_id']);
                                        @endphp
                                        @if($menuItem)
                                            <div class="flex justify-between items-start group">
                                                <div class="flex-1 pr-4">
                                                    <p class="font-bold text-sm text-gray-900 dark:text-gray-100">{{ $menuItem['name'] }}</p>
                                                    <p class="text-xs text-gray-500 font-medium mt-0.5">RM {{ number_format($menuItem['price'], 2) }}</p>
                                                </div>
                                                <div class="flex items-center gap-2 bg-gray-100 dark:bg-gray-800 rounded-lg p-1">
                                                    <button type="button" wire:click="updateQuantity({{ $index }}, -1)" class="w-7 h-7 rounded-md bg-white dark:bg-gray-700 shadow-sm flex items-center justify-center text-gray-600 dark:text-gray-200 hover:text-primary-600 transition">
                                                        <x-filament::icon icon="heroicon-m-minus" class="w-4 h-4" />
                                                    </button>
                                                    <span class="font-bold w-4 text-center text-sm">{{ $cartItem['quantity'] }}</span>
                                                    <button type="button" wire:click="updateQuantity({{ $index }}, 1)" class="w-7 h-7 rounded-md bg-white dark:bg-gray-700 shadow-sm flex items-center justify-center text-gray-600 dark:text-gray-200 hover:text-primary-600 transition">
                                                        <x-filament::icon icon="heroicon-m-plus" class="w-4 h-4" />
                                                    </button>
                                                </div>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>

                                <div class="border-t border-dashed border-gray-200 dark:border-gray-700 pt-4 mb-6">
                                    <div class="flex justify-between items-end">
                                        <span class="text-gray-500 font-medium text-sm">Subtotal</span>
                                        <span class="text-2xl font-extrabold text-gray-900 dark:text-white">RM {{ number_format($total, 2) }}</span>
                                    </div>
                                </div>

                                <form wire:submit.prevent="checkout">
                                    <div class="mb-6">
                                        {{ $this->form }}
                                    </div>

                                    @if($setting->qr_payment_image)
                                        <div class="mb-6 p-4 bg-gray-50 dark:bg-gray-800/50 rounded-2xl border border-gray-100 dark:border-gray-700 text-center">
                                            <p class="font-bold text-gray-900 dark:text-white mb-1">Scan to Pay</p>
                                            <p class="text-sm text-gray-500 mb-4">Please scan the QR code to make your payment of <strong>RM {{ number_format($total, 2) }}</strong> before placing the order.</p>
                                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('online_ordering')->url($setting->qr_payment_image) }}" alt="Payment QR Code" class="w-full max-w-[200px] mx-auto rounded-xl border border-gray-200 shadow-sm mb-3">
                                            <a href="{{ \Illuminate\Support\Facades\Storage::disk('online_ordering')->url($setting->qr_payment_image) }}" download="Payment_QR.png" class="inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-semibold bg-white dark:bg-gray-700 text-gray-700 dark:text-white border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-600 transition shadow-sm">
                                                <x-filament::icon icon="heroicon-o-arrow-down-tray" class="w-4 h-4" />
                                                Download QR Code
                                            </a>
                                        </div>
                                    @endif

                                    <x-filament::button
                                        type="submit"
                                        color="primary"
                                        size="xl"
                                        class="w-full text-lg font-bold shadow-md"
                                        :disabled="!$setting->accepting_orders"
                                    >
                                        Place Order
                                    </x-filament::button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Mobile Sticky Floating Cart Bar -->
    @if(!empty($cart))
        <div class="lg:hidden fixed bottom-0 left-0 right-0 bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-800 p-4 shadow-[0_-10px_15px_-3px_rgba(0,0,0,0.1)] z-50 flex justify-between items-center pb-safe">
            <div class="flex flex-col cursor-pointer" onclick="document.getElementById('mobile-cart-section').scrollIntoView({behavior: 'smooth'})">
                <div class="flex items-center gap-2 text-primary-600 dark:text-primary-400">
                    <x-filament::icon icon="heroicon-o-shopping-bag" class="w-6 h-6" />
                    <span class="font-bold text-lg">{{ collect($cart)->sum('quantity') }} items</span>
                </div>
                <span class="text-sm font-extrabold text-gray-900 dark:text-white">RM {{ number_format($total, 2) }}</span>
            </div>
            <x-filament::button
                color="primary"
                size="lg"
                class="shadow-md"
                onclick="document.getElementById('mobile-cart-section').scrollIntoView({behavior: 'smooth'})"
            >
                Checkout
            </x-filament::button>
        </div>
    @endif

    <style>
        .hide-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .hide-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
        .custom-scrollbar::-webkit-scrollbar {
            width: 4px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: #cbd5e1;
            border-radius: 20px;
        }
        .dark .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: #334155;
        }
    </style>
</x-filament-panels::page>
