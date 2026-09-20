@php
    $recordTotal = array_sum($impact['records']);
    $linkTotal = array_sum($impact['links']);
@endphp

<div style="display: flex; flex-direction: column; gap: 1rem; font-size: 0.875rem; text-align: left;">
    <div class="text-danger-600 dark:text-danger-400" style="display: flex; align-items: center; gap: 0.5rem; font-weight: 600;">
        <x-filament::icon icon="heroicon-o-exclamation-triangle" style="width: 1.25rem; height: 1.25rem; flex-shrink: 0;" />
        Warning: this action is permanent and cannot be undone.
    </div>

    @if ($recordTotal || $linkTotal)
        <p>Deleting this outlet will also permanently remove the following data:</p>

        @foreach ([
            'records' => ['Outlet data', null],
            'links' => ['Links to this outlet', 'Only the link to this outlet is removed. The items, staff, taxes, etc. themselves are kept.'],
        ] as $group => [$heading, $note])
            @if (count($impact[$group]))
                <div>
                    <p style="font-weight: 600; margin-bottom: 0.25rem;">{{ $heading }}</p>
                    @if ($note)
                        <p class="text-gray-500 dark:text-gray-400" style="font-size: 0.75rem; margin-bottom: 0.25rem;">{{ $note }}</p>
                    @endif
                    <ul style="list-style: disc; padding-left: 1.25rem; margin: 0; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 1.5rem; row-gap: 0.25rem;">
                        @foreach ($impact[$group] as $label => $count)
                            <li>{{ $label }}: <strong>{{ number_format($count) }}</strong></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endforeach

        <div class="border-danger-300 bg-danger-50 text-danger-700 dark:border-danger-700 dark:bg-danger-950 dark:text-danger-300" style="border-width: 1px; border-style: solid; border-radius: 0.5rem; padding: 0.75rem; font-weight: 600;">
            {{ number_format($recordTotal + $linkTotal) }} records in total will be deleted.
        </div>
    @else
        <p>This outlet has no related data, so nothing else will be deleted.</p>
    @endif

    <p style="font-weight: 500;">Are you sure you want to delete this outlet?</p>
</div>
