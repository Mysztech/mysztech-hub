<x-filament-panels::page>
    @if(!$setting)
        <x-filament::section>
            <div class="text-center py-12">
                <p class="text-gray-500">Storefront not found.</p>
            </div>
        </x-filament::section>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left Column: Menu -->
            <div class="lg:col-span-2 space-y-6">
                
                @if(!$setting->accepting_orders)
                    <div class="bg-warning-50 border border-warning-200 text-warning-800 px-4 py-3 rounded-xl shadow-sm flex items-center gap-3">
                        <x-filament::icon icon="heroicon-o-exclamation-triangle" class="w-5 h-5 text-warning-500" />
                        <span>Sorry, we are currently not accepting new orders.</span>
                    </div>
                @else
                    <div class="bg-info-50 border border-info-200 text-info-800 px-4 py-3 rounded-xl shadow-sm flex items-center gap-3">
                        <x-filament::icon icon="heroicon-o-information-circle" class="w-5 h-5 text-info-500" />
                        <span>Payment is collected at pickup.</span>
                    </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($menu as $item)
                        <x-filament::section>
                            <div class="flex justify-between items-start gap-4 h-full">
                                <div class="flex-1">
                                    <h3 class="font-bold text-lg leading-tight mb-1">{{ $item['name'] }}</h3>
                                    <p class="text-primary-600 font-semibold mb-2">RM {{ number_format($item['price'], 2) }}</p>
                                    @if($item['description'])
                                        <p class="text-sm text-gray-500 line-clamp-2">{{ $item['description'] }}</p>
                                    @endif
                                </div>
                                <div class="flex-shrink-0 flex flex-col items-end gap-2">
                                    @if($item['image_url'])
                                        <img src="{{ $item['image_url'] }}" alt="{{ $item['name'] }}" class="w-20 h-20 object-cover rounded-lg shadow-sm border border-gray-100">
                                    @endif
                                    
                                    <x-filament::button
                                        size="sm"
                                        color="primary"
                                        icon="heroicon-m-plus"
                                        wire:click="addToCart('{{ $item['id'] }}')"
                                        :disabled="!$setting->accepting_orders"
                                    >
                                        Add
                                    </x-filament::button>
                                </div>
                            </div>
                        </x-filament::section>
                    @endforeach
                </div>
            </div>

            <!-- Right Column: Cart & Checkout -->
            <div class="space-y-6">
                <x-filament::section>
                    <x-slot name="heading">
                        <div class="flex items-center gap-2">
                            <x-filament::icon icon="heroicon-o-shopping-bag" class="w-5 h-5" />
                            <span>Your Order</span>
                        </div>
                    </x-slot>

                    @if(empty($cart))
                        <div class="text-center py-8 text-gray-400 flex flex-col items-center">
                            <x-filament::icon icon="heroicon-o-shopping-cart" class="w-12 h-12 mb-3 opacity-20" />
                            <p>Your cart is empty</p>
                        </div>
                    @else
                        <div class="space-y-4 mb-6">
                            @foreach($cart as $index => $cartItem)
                                @php
                                    $menuItem = $menu->firstWhere('id', $cartItem['item_id']);
                                @endphp
                                @if($menuItem)
                                    <div class="flex justify-between items-center bg-gray-50 dark:bg-gray-900 rounded-lg p-3">
                                        <div class="flex-1">
                                            <p class="font-medium text-sm">{{ $menuItem['name'] }}</p>
                                            <p class="text-xs text-gray-500">RM {{ number_format($menuItem['price'], 2) }}</p>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <button type="button" wire:click="updateQuantity({{ $index }}, -1)" class="w-7 h-7 rounded-full bg-white dark:bg-gray-800 border shadow-sm flex items-center justify-center text-gray-600 hover:bg-gray-100 transition">
                                                <x-filament::icon icon="heroicon-m-minus" class="w-4 h-4" />
                                            </button>
                                            <span class="font-semibold w-4 text-center text-sm">{{ $cartItem['quantity'] }}</span>
                                            <button type="button" wire:click="updateQuantity({{ $index }}, 1)" class="w-7 h-7 rounded-full bg-white dark:bg-gray-800 border shadow-sm flex items-center justify-center text-gray-600 hover:bg-gray-100 transition">
                                                <x-filament::icon icon="heroicon-m-plus" class="w-4 h-4" />
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                        
                        <div class="border-t border-gray-200 dark:border-gray-700 pt-4 mb-6">
                            <div class="flex justify-between items-center text-lg font-bold">
                                <span>Total</span>
                                <span>RM {{ number_format($total, 2) }}</span>
                            </div>
                        </div>

                        <form wire:submit.prevent="checkout">
                            {{ $this->form }}

                            <div class="mt-6">
                                <x-filament::button
                                    type="submit"
                                    color="primary"
                                    size="lg"
                                    class="w-full"
                                    :disabled="!$setting->accepting_orders"
                                >
                                    Place Order
                                </x-filament::button>
                            </div>
                        </form>
                    @endif
                </x-filament::section>
            </div>
        </div>
    @endif
</x-filament-panels::page>
