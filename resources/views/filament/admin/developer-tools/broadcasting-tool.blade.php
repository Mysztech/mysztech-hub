<div class="grid gap-y-6">
    <div class="grid gap-6 lg:grid-cols-2">
        <x-filament::section>
            <x-slot name="heading">Server connection</x-slot>
            <x-slot name="description">Used by Laravel to publish events (BROADCAST_CONNECTION = {{ $driver }}).</x-slot>

            <dl class="grid gap-3 sm:grid-cols-2">
                @foreach ($server as $label => $value)
                    <div>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                        <dd class="mt-1 break-all font-mono text-sm font-medium text-gray-950 dark:text-white">
                            {{ filled($value) ? $value : '—' }}
                        </dd>
                    </div>
                @endforeach
            </dl>

            <div class="mt-4 grid gap-3">
                <div>
                    <x-filament::button color="gray" icon="heroicon-m-bolt" wire:click="testConnection" wire:target="testConnection">
                        Test server connection
                    </x-filament::button>
                </div>

                @if ($connectionResult)
                    <x-filament::callout
                        :color="$connectionResult['success'] ? 'success' : 'danger'"
                        :icon="$connectionResult['success'] ? 'heroicon-o-check-circle' : 'heroicon-o-x-circle'"
                        :heading="$connectionResult['success'] ? 'Connection OK' : 'Connection failed'"
                        :description="$connectionResult['message']"
                    />
                @endif
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Browser client</x-slot>
            <x-slot name="description">Used by this page to listen (VITE_REVERB_* — set at build time).</x-slot>

            <dl class="grid gap-3 sm:grid-cols-2">
                @foreach ($client as $label => $value)
                    <div>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                        <dd class="mt-1 break-all font-mono text-sm font-medium text-gray-950 dark:text-white">
                            {{ filled($value) ? $value : '—' }}
                        </dd>
                    </div>
                @endforeach
            </dl>
        </x-filament::section>
    </div>

    <x-filament::section>
        <x-slot name="heading">Live test</x-slot>
        <x-slot name="description">Send a broadcast from the server and watch this browser receive it through the panel's own Echo client.</x-slot>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="grid content-start gap-3">
                <form wire:submit="sendTestBroadcast" class="grid gap-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-950 dark:text-white">Message</label>
                        <x-filament::input.wrapper :valid="! $errors->has('message')">
                            <x-filament::input type="text" wire:model="message" />
                        </x-filament::input.wrapper>
                        @error('message') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <x-filament::button type="submit" icon="heroicon-m-paper-airplane" wire:target="sendTestBroadcast">
                            Send test broadcast
                        </x-filament::button>
                    </div>
                </form>

                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Nothing arriving? Check that a queue worker is running, that this site's domain is in the WebSocket cluster's allowed origins,
                    and that the browser client above shows the right host and key.
                </p>
            </div>

            {{-- The listener is pure browser state, so Livewire must never morph it. --}}
            <div
                wire:ignore
                class="grid content-start gap-3"
                x-data="{
                    status: 'connecting',
                    detail: 'Waiting for the Echo client…',
                    messages: [],
                    pusher: null,
                    onState: null,

                    init() {
                        let attempts = 0;
                        const wait = setInterval(() => {
                            if (window.Echo) {
                                clearInterval(wait);
                                this.connect();
                            } else if (++attempts > 20) {
                                clearInterval(wait);
                                this.status = 'error';
                                this.detail = 'Echo is not initialized — VITE_REVERB_APP_KEY / VITE_REVERB_HOST are probably missing from this build.';
                            }
                        }, 250);
                    },

                    connect() {
                        this.pusher = window.Echo.connector?.pusher ?? null;

                        window.Echo.channel('test-channel').listen('.test-event', (event) => {
                            this.messages.unshift({ ...event, receivedAt: new Date().toLocaleTimeString() });
                            this.messages = this.messages.slice(0, 20);
                        });

                        if (! this.pusher) {
                            this.status = 'error';
                            this.detail = 'Echo is initialized but has no Pusher-protocol connector.';
                            return;
                        }

                        this.onState = ({ current }) => this.setState(current);
                        this.pusher.connection.bind('state_change', this.onState);
                        this.setState(this.pusher.connection.state);
                    },

                    setState(state) {
                        this.status = state;
                        this.detail = {
                            connected: 'Connected — listening on test-channel.',
                            connecting: 'Connecting…',
                            unavailable: 'Cannot reach the WebSocket server. Retrying…',
                            failed: 'Connection failed (blocked by the browser or the server refused it).',
                            disconnected: 'Disconnected.',
                        }[state] ?? state;
                    },

                    destroy() {
                        if (this.pusher && this.onState) this.pusher.connection.unbind('state_change', this.onState);
                        window.Echo?.leave('test-channel');
                    },
                }"
            >
                <div class="flex items-start gap-2">
                    <span
                        class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full"
                        :class="{
                            'bg-success-500': status === 'connected',
                            'bg-warning-500': status === 'connecting' || status === 'unavailable',
                            'bg-danger-500': status === 'error' || status === 'failed' || status === 'disconnected',
                        }"
                    ></span>
                    <p class="text-sm text-gray-700 dark:text-gray-300" x-text="detail"></p>
                </div>

                <template x-if="messages.length === 0">
                    <p class="text-sm text-gray-500 dark:text-gray-400">No messages received yet.</p>
                </template>

                <ul class="grid max-h-72 gap-2 overflow-auto">
                    <template x-for="(message, index) in messages" :key="index">
                        <li class="rounded-lg bg-gray-50 p-3 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                            <p class="text-sm font-medium text-gray-950 dark:text-white" x-text="message.message"></p>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Sent <span x-text="message.timestamp"></span> · received <span x-text="message.receivedAt"></span>
                            </p>
                        </li>
                    </template>
                </ul>
            </div>
        </div>
    </x-filament::section>
</div>
