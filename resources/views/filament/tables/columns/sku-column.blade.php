@php
    $skus = $getSkus();
    $primarySku = $getPrimarySku();
    $hasMultiple = count($skus) > 1;
@endphp

<div class="fi-ta-text">
    @if ($primarySku)
        <span class="fi-ta-text-item">
            {{ $primarySku }}
        </span>
        @if ($hasMultiple)
            <span class="text-xs text-gray-500 dark:text-gray-400 ml-1">
                (+{{ count($skus) - 1 }})
            </span>
        @endif
    @else
        <span class="text-gray-400 dark:text-gray-500">—</span>
    @endif
</div>
