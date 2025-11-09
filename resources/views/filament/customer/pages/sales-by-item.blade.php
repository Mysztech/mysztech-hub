<x-filament-panels::page>
    <form wire:submit.prevent="submit">
        {{ $this->form }}

        {{-- <x-filament::button type="submit" class="mt-4 ">
            Save
        </x-filament::button> --}}
    </form>

    <div>
        {{ $this->table }}
    </div>
</x-filament-panels::page>
