<x-filament-panels::page>
    <form wire:submit.prevent="submit">
        {{ $this->form }}
    </form>

    <div>
        {{ $this->table }}
    </div>
</x-filament-panels::page>
