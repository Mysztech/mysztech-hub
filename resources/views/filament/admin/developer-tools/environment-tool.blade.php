<x-filament::section>
    <x-slot name="heading">Environment variables</x-slot>
    <x-slot name="description">
        {{ number_format($total) }} variables. Values that look like secrets are hidden unless you reveal them.
    </x-slot>

    <div class="grid gap-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <div class="min-w-64 flex-1">
                <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
                    <x-filament::input
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Search variable names…"
                    />
                </x-filament::input.wrapper>
            </div>

            <x-filament::button
                wire:click="toggleReveal"
                :color="$revealSensitive ? 'danger' : 'gray'"
                :icon="$revealSensitive ? 'heroicon-m-eye-slash' : 'heroicon-m-eye'"
            >
                {{ $revealSensitive ? 'Hide sensitive values' : 'Reveal sensitive values' }}
            </x-filament::button>
        </div>

        <div class="overflow-x-auto rounded-lg ring-1 ring-gray-950/10 dark:ring-white/20">
            <table class="w-full divide-y divide-gray-200 text-start text-sm dark:divide-white/10">
                <thead class="bg-gray-50 dark:bg-white/5">
                    <tr>
                        <th class="px-3 py-2 text-start font-semibold text-gray-950 dark:text-white">Variable</th>
                        <th class="px-3 py-2 text-start font-semibold text-gray-950 dark:text-white">Value</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                    @forelse ($rows as $row)
                        <tr wire:key="env-{{ $row['key'] }}">
                            <td class="px-3 py-2 align-top font-mono text-xs font-medium text-gray-950 dark:text-white">
                                {{ $row['key'] }}
                                @if ($row['sensitive'])
                                    <x-filament::badge color="warning" size="sm" class="ms-2 inline-flex">sensitive</x-filament::badge>
                                @endif
                            </td>
                            <td class="break-all px-3 py-2 font-mono text-xs text-gray-600 dark:text-gray-300">
                                {{ $row['value'] }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="px-3 py-6 text-center text-gray-500 dark:text-gray-400">
                                No variables match your search.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament::section>
