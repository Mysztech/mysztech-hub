@php
    $barcodes = $getBarcodes();
    $primaryBarcode = $getPrimaryBarcode();
    $hasMultiple = count($barcodes) > 1;
@endphp

<div class="fi-ta-text">
    @if ($primaryBarcode)
        <span class="fi-ta-text-item">
            {{ $primaryBarcode }}
        </span>
        @if ($hasMultiple)
            <span class="text-xs text-gray-500 dark:text-gray-400 ml-1">
                (+{{ count($barcodes) - 1 }})
            </span>
        @endif
    @else
        <span class="text-gray-400 dark:text-gray-500">—</span>
    @endif
</div>
