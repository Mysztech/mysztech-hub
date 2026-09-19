<x-filament-panels::page>
    <x-filament::callout
        icon="heroicon-o-exclamation-triangle"
        color="warning"
        heading="Super admin only"
        description="These tools act on the live environment: they send real broadcasts and emails, dispatch queue jobs and can show secrets. Use them deliberately."
    />

    <div
        x-data="{ tab: $persist('broadcasting').as('developer-tools-tab') }"
        x-init="if (! ['broadcasting', 'queue', 'email', 'environment', 'phpinfo'].includes(tab)) tab = 'broadcasting'"
        class="grid gap-y-6"
    >
        <x-filament::tabs label="Developer tools">
            <x-filament::tabs.item
                icon="heroicon-o-signal"
                alpine-active="tab === 'broadcasting'"
                x-on:click="tab = 'broadcasting'"
            >
                Broadcasting
            </x-filament::tabs.item>

            <x-filament::tabs.item
                icon="heroicon-o-queue-list"
                alpine-active="tab === 'queue'"
                x-on:click="tab = 'queue'"
            >
                Queue
            </x-filament::tabs.item>

            <x-filament::tabs.item
                icon="heroicon-o-envelope"
                alpine-active="tab === 'email'"
                x-on:click="tab = 'email'"
            >
                Email
            </x-filament::tabs.item>

            <x-filament::tabs.item
                icon="heroicon-o-command-line"
                alpine-active="tab === 'environment'"
                x-on:click="tab = 'environment'"
            >
                Environment
            </x-filament::tabs.item>

            <x-filament::tabs.item
                icon="heroicon-o-cpu-chip"
                alpine-active="tab === 'phpinfo'"
                x-on:click="tab = 'phpinfo'"
            >
                PHP info
            </x-filament::tabs.item>
        </x-filament::tabs>

        {{-- Lazy: a tool only loads the first time its tab is shown. --}}
        <div x-show="tab === 'broadcasting'" x-cloak>
            <livewire:admin.developer-tools.broadcasting-tool lazy />
        </div>

        <div x-show="tab === 'queue'" x-cloak>
            <livewire:admin.developer-tools.queue-tool lazy />
        </div>

        <div x-show="tab === 'email'" x-cloak>
            <livewire:admin.developer-tools.email-tool lazy />
        </div>

        <div x-show="tab === 'environment'" x-cloak>
            <livewire:admin.developer-tools.environment-tool lazy />
        </div>

        <div x-show="tab === 'phpinfo'" x-cloak>
            <livewire:admin.developer-tools.php-info-tool lazy />
        </div>
    </div>
</x-filament-panels::page>
