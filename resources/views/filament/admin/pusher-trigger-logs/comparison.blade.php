@php
    $result = app(\App\Services\PusherTriggerComparison::class)->compare($getRecord());
    $rows = $result['rows'];
    $status = $result['status'];
@endphp

<x-dynamic-component :component="$getEntryWrapperView()" :entry="$entry">
    <div class="grid gap-y-3">
        <div class="text-sm text-gray-950 dark:text-white">
            <strong>{{ $result['model'] }}</strong>
            <span class="font-mono text-xs">{{ $result['model_id'] }}</span>
            @if ($result['event'])
                <x-filament::badge class="ms-1" style="display: inline-flex;">{{ $result['event'] }}</x-filament::badge>
            @endif
        </div>

        @if ($result['message'])
            <x-filament::badge
                :color="$status === \App\Services\PusherTriggerComparison::STATUS_ERROR ? 'danger' : 'warning'"
                icon="heroicon-m-information-circle"
                style="white-space: normal; height: auto;"
            >
                {{ $result['message'] }}
            </x-filament::badge>
        @endif

        @if ($status === \App\Services\PusherTriggerComparison::STATUS_COMPARED)
            @if ($result['differing'] === 0)
                <x-filament::badge color="success" icon="heroicon-m-check-circle" style="white-space: normal; height: auto;">
                    Nothing differs: the record still matches what was broadcast.
                </x-filament::badge>
            @else
                <x-filament::badge color="warning" icon="heroicon-m-exclamation-triangle" style="white-space: normal; height: auto;">
                    {{ $result['differing'] }} {{ \Illuminate\Support\Str::plural('field', $result['differing']) }} differ from what was broadcast.
                </x-filament::badge>
            @endif
        @endif

        @if ($rows !== [])
            <div class="text-xs text-gray-500 dark:text-gray-400">
                {{ $result['differing'] }} of {{ count($rows) }} fields differ.
                The server row is as of now, not as of the broadcast, so a difference means the record changed since or the broadcast was wrong.
                Relations loaded when the event fired may not appear on the server side.
                Values are cut at {{ number_format(\App\Services\PusherTriggerComparison::MAX_VALUE_LENGTH) }} characters.
            </div>

            <div class="overflow-x-auto rounded-lg ring-1 ring-gray-950/10 dark:ring-white/20">
                <table class="w-full divide-y divide-gray-200 text-start text-xs dark:divide-white/10">
                    <thead class="bg-gray-50 dark:bg-white/5">
                        <tr>
                            <th class="px-3 py-2 text-start font-semibold text-gray-950 dark:text-white">Field</th>
                            <th class="px-3 py-2 text-start font-semibold text-gray-950 dark:text-white">Server row now</th>
                            <th class="px-3 py-2 text-start font-semibold text-gray-950 dark:text-white">Broadcast</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                        @foreach ($rows as $row)
                            <tr wire:key="pcmp-{{ $row['field'] }}" @if ($row['differs']) style="background-color: rgba(245, 158, 11, 0.15);" @endif>
                                <td class="px-3 py-2 align-top font-mono font-medium text-gray-950 dark:text-white">{{ $row['field'] }}</td>
                                <td class="break-all px-3 py-2 align-top font-mono text-gray-600 dark:text-gray-300">{{ $row['existing'] ?? '—' }}</td>
                                <td class="break-all px-3 py-2 align-top font-mono text-gray-600 dark:text-gray-300">{{ $row['received'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-dynamic-component>
