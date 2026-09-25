@php($stats = $this->stats())

<x-filament-panels::page>
    <x-filament::callout
        icon="heroicon-o-information-circle"
        color="info"
        heading="What a stale change is"
        description="A device pushed a change whose updated_at is older than the server row's, so the server ignored it and touched the row to tell devices about the newer data. Open Compare to see the row as the server had it next to what the device sent. An 'Older by' of exactly a whole timezone offset (8h) means the device stamped its time in a different timezone than the server."
    />

    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(14rem, 1fr)); gap: 0.75rem;">
        <div class="rounded-lg p-3 ring-1 ring-gray-950/10 dark:ring-white/20">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Stale changes</div>
            <div class="text-2xl font-semibold text-gray-950 dark:text-white">{{ number_format($stats['stale']) }}</div>
        </div>

        <div class="rounded-lg p-3 ring-1 ring-gray-950/10 dark:ring-white/20">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Records affected</div>
            <div class="text-2xl font-semibold text-gray-950 dark:text-white">{{ number_format($stats['records']) }}</div>
        </div>

        <div class="rounded-lg p-3 ring-1 ring-gray-950/10 dark:ring-white/20">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Likely timezone mismatch</div>
            <div class="text-2xl font-semibold {{ $stats['timezone'] > 0 ? 'text-warning-600 dark:text-warning-400' : 'text-gray-950 dark:text-white' }}">{{ number_format($stats['timezone']) }}</div>
        </div>

        <div class="rounded-lg p-3 ring-1 ring-gray-950/10 dark:ring-white/20">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Most affected model</div>
            <div class="text-2xl font-semibold text-gray-950 dark:text-white">
                {{ $stats['topModel'] ?? '—' }}
                @if ($stats['topModel'])
                    <span class="text-sm font-normal text-gray-500 dark:text-gray-400">({{ number_format($stats['topModelCount']) }})</span>
                @endif
            </div>
        </div>
    </div>

    {{ $this->table }}
</x-filament-panels::page>
