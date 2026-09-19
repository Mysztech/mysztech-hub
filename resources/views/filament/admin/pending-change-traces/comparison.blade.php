@php
    $record = $getRecord();
    $rows = $record->comparisonRows();
    $behind = $record->staleForHumans();
    $hint = $record->meta['timezoneHint'] ?? null;
    $differing = collect($rows)->where('differs', true)->count();
@endphp

<x-dynamic-component :component="$getEntryWrapperView()" :entry="$entry">
    <div class="grid gap-y-3">
        @if ($behind)
            <div class="text-sm text-gray-950 dark:text-white">
                The change was <strong>{{ $behind }}</strong>.
            </div>
        @endif

        @if ($hint)
            <x-filament::badge color="warning" icon="heroicon-m-clock" style="white-space: normal; height: auto;">
                {{ $hint }}
            </x-filament::badge>
        @endif

        @if ($differing === 0 && isset($record->meta['existing'], $record->meta['received']))
            <x-filament::badge color="success" icon="heroicon-m-check-circle" style="white-space: normal; height: auto;">
                Nothing differs: the device re-sent data the server already had.
            </x-filament::badge>
        @endif

        <div class="text-xs text-gray-500 dark:text-gray-400">
            {{ $differing }} of {{ count($rows) }} fields differ.
            Values are cut at 1,000 characters; passwords, tokens and PINs are masked.
        </div>

        <div class="overflow-x-auto rounded-lg ring-1 ring-gray-950/10 dark:ring-white/20">
            <table class="w-full divide-y divide-gray-200 text-start text-xs dark:divide-white/10">
                <thead class="bg-gray-50 dark:bg-white/5">
                    <tr>
                        <th class="px-3 py-2 text-start font-semibold text-gray-950 dark:text-white">Field</th>
                        <th class="px-3 py-2 text-start font-semibold text-gray-950 dark:text-white">Server row</th>
                        <th class="px-3 py-2 text-start font-semibold text-gray-950 dark:text-white">Received</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                    @foreach ($rows as $row)
                        <tr wire:key="cmp-{{ $row['field'] }}" @if ($row['differs']) style="background-color: rgba(245, 158, 11, 0.15);" @endif>
                            <td class="px-3 py-2 align-top font-mono font-medium text-gray-950 dark:text-white">{{ $row['field'] }}</td>
                            <td class="break-all px-3 py-2 align-top font-mono text-gray-600 dark:text-gray-300">{{ $row['existing'] ?? '—' }}</td>
                            <td class="break-all px-3 py-2 align-top font-mono text-gray-600 dark:text-gray-300">{{ $row['received'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-dynamic-component>
