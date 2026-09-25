<x-filament::section>
    <x-slot name="heading">PHP info</x-slot>
    <x-slot name="description">
        Full phpinfo() output for this server. Environment variables and request headers are left out unless you include them.
    </x-slot>

    <div class="grid gap-y-4">
        {{-- Quick facts --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(14rem, 1fr)); gap: 0.75rem;">
            @foreach ($summary as $label => $value)
                <div class="rounded-lg p-3 ring-1 ring-gray-950/10 dark:ring-white/20" wire:key="phpinfo-{{ $label }}">
                    <div class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $label }}</div>
                    <div class="break-all font-mono text-sm text-gray-950 dark:text-white">{{ $value }}</div>
                </div>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <x-filament::button
                wire:click="toggleSecrets"
                :color="$includeSecrets ? 'danger' : 'gray'"
                :icon="$includeSecrets ? 'heroicon-m-eye-slash' : 'heroicon-m-eye'"
            >
                {{ $includeSecrets ? 'Hide environment & request variables' : 'Include environment & request variables' }}
            </x-filament::button>

            @if ($includeSecrets)
                <x-filament::badge color="danger" icon="heroicon-m-exclamation-triangle">
                    Showing secrets: every environment variable, cookies and request headers
                </x-filament::badge>
            @endif
        </div>

        @if ($available)
            {{-- Sandboxed (no scripts, no same-origin) so phpinfo's own page styles stay inside the frame. --}}
            <iframe
                wire:key="phpinfo-frame-{{ $includeSecrets ? 'full' : 'safe' }}"
                title="phpinfo()"
                sandbox=""
                srcdoc="{{ $document }}"
                class="w-full rounded-lg bg-white ring-1 ring-gray-950/10 dark:ring-white/20"
                style="height: 75vh; min-height: 24rem;"
            ></iframe>
        @else
            <x-filament::callout
                icon="heroicon-o-exclamation-triangle"
                color="warning"
                heading="phpinfo() is disabled on this server"
                description="It is listed in disable_functions in php.ini. The loaded extensions are listed below."
            />

            <div class="flex flex-wrap gap-2">
                @foreach ($extensions as $extension)
                    <x-filament::badge color="gray" wire:key="phpinfo-ext-{{ $extension }}">{{ $extension }}</x-filament::badge>
                @endforeach
            </div>
        @endif
    </div>
</x-filament::section>
