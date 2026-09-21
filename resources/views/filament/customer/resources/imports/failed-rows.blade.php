@php
    $failedRows = \App\Filament\Customer\Resources\ImportResource::failedRows($getRecord())->orderBy('id')->get();
@endphp

<x-dynamic-component :component="$getEntryWrapperView()" :entry="$entry">
    @if ($failedRows->isEmpty())
        <x-filament::badge color="success" icon="heroicon-m-check-circle" style="white-space: normal; height: auto;">
            No failed rows were recorded for this import.
        </x-filament::badge>
    @else
        <div class="text-sm text-gray-600 dark:text-gray-300" style="margin-bottom: 0.75rem;">
            Showing all {{ number_format($failedRows->count()) }} failed {{ \Illuminate\Support\Str::plural('row', $failedRows->count()) }}.
        </div>

        <div style="max-height: 40rem; overflow-y: auto; display: grid; gap: 0.75rem; padding-right: 0.5rem;">
            @foreach ($failedRows as $index => $failedRow)
                @php
                    $data = is_array($failedRow->data) ? $failedRow->data : (json_decode($failedRow->data, true) ?? []);
                    // Blank cells only add noise to the row data.
                    $data = array_filter($data, fn ($value) => filled($value));
                @endphp

                <div style="border: 1px solid rgba(239, 68, 68, 0.45); border-radius: 0.5rem; padding: 0.75rem 1rem;">
                    <div style="margin-bottom: 0.5rem;">
                        <x-filament::badge color="danger">Failed row {{ $index + 1 }}</x-filament::badge>
                    </div>

                    <div
                        class="text-sm"
                        style="background: rgba(239, 68, 68, 0.1); border-radius: 0.375rem; padding: 0.5rem 0.75rem; white-space: pre-line; overflow-wrap: anywhere;"
                    >{{ $failedRow->validation_error ?: 'No reason was recorded for this row.' }}</div>

                    @if ($data !== [])
                        <dl class="text-xs" style="margin-top: 0.5rem; display: grid; grid-template-columns: max-content 1fr; gap: 0.125rem 0.75rem;">
                            @foreach ($data as $key => $value)
                                <dt class="text-gray-500 dark:text-gray-400">{{ $key }}</dt>
                                <dd class="text-gray-950 dark:text-white" style="overflow-wrap: anywhere;">{{ is_array($value) ? json_encode($value) : $value }}</dd>
                            @endforeach
                        </dl>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</x-dynamic-component>
