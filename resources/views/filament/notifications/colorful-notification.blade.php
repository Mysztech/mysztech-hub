@php
    $status = $notification->getStatus();
    $title = $notification->getTitle();
    $body = $notification->getBody();

    $colors = match($status) {
        'danger' => [
            'bg' => 'bg-red-600',
            'light_bg' => 'bg-red-50',
            'border' => 'border-red-700',
            'text' => 'text-red-900',
            'light_text' => 'text-red-700',
            'icon_bg' => 'bg-red-100',
            'icon' => 'text-red-600',
        ],
        'success' => [
            'bg' => 'bg-green-600',
            'light_bg' => 'bg-green-50',
            'border' => 'border-green-700',
            'text' => 'text-green-900',
            'light_text' => 'text-green-700',
            'icon_bg' => 'bg-green-100',
            'icon' => 'text-green-600',
        ],
        'warning' => [
            'bg' => 'bg-yellow-500',
            'light_bg' => 'bg-yellow-50',
            'border' => 'border-yellow-600',
            'text' => 'text-yellow-900',
            'light_text' => 'text-yellow-800',
            'icon_bg' => 'bg-yellow-100',
            'icon' => 'text-yellow-600',
        ],
        'info' => [
            'bg' => 'bg-blue-600',
            'light_bg' => 'bg-blue-50',
            'border' => 'border-blue-700',
            'text' => 'text-blue-900',
            'light_text' => 'text-blue-700',
            'icon_bg' => 'bg-blue-100',
            'icon' => 'text-blue-600',
        ],
        default => [
            'bg' => 'bg-gray-600',
            'light_bg' => 'bg-gray-50',
            'border' => 'border-gray-700',
            'text' => 'text-gray-900',
            'light_text' => 'text-gray-700',
            'icon_bg' => 'bg-gray-100',
            'icon' => 'text-gray-600',
        ],
    };

    $icon = match($status) {
        'danger' => 'heroicon-m-exclamation-circle',
        'success' => 'heroicon-m-check-circle',
        'warning' => 'heroicon-m-exclamation-triangle',
        'info' => 'heroicon-m-information-circle',
        default => 'heroicon-m-bell',
    };
@endphp

<x-filament-notifications::notification
    :notification="$notification"
    class="flex w-80 rounded-lg overflow-hidden shadow-2xl"
    x-transition:enter="transition ease-out duration-500"
    x-transition:enter-start="opacity-0 translate-x-full scale-95"
    x-transition:enter-end="opacity-100 translate-x-0 scale-100"
    x-transition:leave="transition ease-in duration-300"
    x-transition:leave-start="opacity-100 translate-x-0 scale-100"
    x-transition:leave-end="opacity-0 translate-x-full scale-95"
>
    <div class="flex w-full {{ $colors['bg'] }} text-white">
        <div class="flex items-center px-4 py-3 {{ $colors['bg'] }}">
            <x-filament::icon icon="{{ $icon }}" class="h-6 w-6" />
        </div>
        <div class="flex-1 px-4 py-3 flex flex-col justify-center">
            @if($title)
                <p class="text-sm font-bold leading-tight">
                    {{ $title }}
                </p>
            @endif
            @if($body)
                <p class="text-xs mt-1 opacity-90">
                    {{ $body }}
                </p>
            @endif
        </div>
        <button 
    type="button"
    x-on:click="close"
    class="px-3 py-3 hover:opacity-80 transition"
>
            <x-filament::icon icon="heroicon-m-x-mark" class="h-5 w-5" />
        </button>
    </div>
</x-filament-notifications::notification>
