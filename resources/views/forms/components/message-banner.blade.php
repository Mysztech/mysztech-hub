<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div x-data="{ state: $wire.$entangle('{{ $getStatePath() }}') }">

        @if ($getStyle() == 'warning')
        <div
            class="flex items-center bg-amber-100 text-amber-700 text-sm py-4 px-2 border border-amber-400 rounded-sm opacity-80">
            <x-heroicon-o-exclamation-triangle class="h-6 w-6 mr-2" />
            <p> {{ $getContent() }}</p>
        </div>
        @elseif ($getStyle() == 'info')
        <div
            class="flex items-center bg-blue-100 text-blue-700 text-sm py-4 px-2 border border-blue-400 rounded-sm opacity-80">
            <x-heroicon-o-exclamation-circle class="h-6 w-6 mr-2" />
            <p> {{ $getContent() }}</p>
        </div>
        @else
        <div
            class="flex items-center bg-green-100 text-green-700 text-sm py-4 px-2 border border-green-400 rounded-sm opacity-80">
            <x-heroicon-o-check-circle class="h-6 w-6 mr-2" />
            <p> {{ $getContent() }}</p>
        </div>
        @endif
    </div>
</x-dynamic-component>