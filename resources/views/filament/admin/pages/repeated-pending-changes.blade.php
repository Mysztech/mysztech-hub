<x-filament-panels::page>
    <x-filament::callout
        icon="heroicon-o-information-circle"
        color="info"
        heading="How to read this"
        description="Each row is one record and operation. \"Times\" is how often it reached the server; \"Distinct changes\" is how many different client change ids that was. Times higher than distinct changes means a device re-sent the same change; several tokens or POS devices means different devices touched it. Open \"Events\" for the individual requests."
    />

    {{ $this->table }}
</x-filament-panels::page>
