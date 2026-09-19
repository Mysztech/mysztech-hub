<x-filament-panels::page>
    {{-- Copy button: the row action sends the report text here as a browser event. --}}
    <div
        x-data="{
            async copy(text) {
                let copied = false

                try {
                    await navigator.clipboard.writeText(text)
                    copied = true
                } catch (error) {
                    // Insecure page or clipboard permission denied: fall back to a hidden textarea.
                    try {
                        const field = document.createElement('textarea')
                        field.value = text
                        field.setAttribute('readonly', '')
                        field.style.position = 'fixed'
                        field.style.opacity = '0'
                        document.body.appendChild(field)
                        field.select()
                        copied = document.execCommand('copy')
                        document.body.removeChild(field)
                    } catch (fallbackError) {
                        copied = false
                    }
                }

                const notification = new FilamentNotification()
                    .title(copied ? 'Copied to clipboard' : 'Could not copy')
                    .body(copied
                        ? text.split('\n').length + ' lines of trace details. Paste them where you need them.'
                        : 'The browser blocked clipboard access. Allow it for this site and try again.')

                copied ? notification.success().send() : notification.danger().send()
            },
        }"
        x-on:copy-to-clipboard.window="copy($event.detail.text ?? $event.detail[0])"
        class="grid gap-y-6"
    >
        <x-filament::callout
            icon="heroicon-o-information-circle"
            color="info"
            heading="How to read this"
            description="Each row is one record and operation. \"Times\" is how often it reached the server; \"Distinct changes\" is how many different client change ids that was. Times higher than distinct changes means a device re-sent the same change; several tokens or POS devices means different devices touched it. Open \"Events\" for the individual requests, or \"Copy\" to put every detail of the row on your clipboard."
        />

        {{ $this->table }}
    </div>
</x-filament-panels::page>
