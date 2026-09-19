<div class="grid gap-y-6">
    <x-filament::section>
        <x-slot name="heading">Mail configuration</x-slot>
        <x-slot name="description">What this environment will use to send email. Passwords are never shown.</x-slot>

        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($mailConfig as $label => $value)
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                    <dd class="mt-1 break-all font-mono text-sm font-medium text-gray-950 dark:text-white">
                        {{ filled($value) ? $value : '—' }}
                    </dd>
                </div>
            @endforeach
        </dl>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Send a test email</x-slot>
        <x-slot name="description">Renders a real receipt PDF and emails it. Pick one of the latest receipts or paste any receipt ID.</x-slot>

        <form wire:submit="sendEmail" class="grid gap-4">
            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-950 dark:text-white">Send to</label>
                    <x-filament::input.wrapper :valid="! $errors->has('email')">
                        <x-filament::input type="email" wire:model="email" placeholder="you@example.com" />
                    </x-filament::input.wrapper>
                    @error('email') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-950 dark:text-white">Receipt</label>
                    <x-filament::input.wrapper :valid="! $errors->has('receiptId')">
                        <x-filament::input type="text" wire:model="receiptId" list="developer-tools-receipts" placeholder="Choose or paste a receipt ID" />
                    </x-filament::input.wrapper>
                    <datalist id="developer-tools-receipts">
                        @foreach ($recentReceipts as $receipt)
                            <option value="{{ $receipt->id }}">
                                {{ $receipt->show_uuid }} · {{ $receipt->outlet?->name }} · {{ $receipt->created_at?->format('d/m/Y H:i') }}
                            </option>
                        @endforeach
                    </datalist>
                    @error('receiptId') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-950 dark:text-white">Delivery</label>
                    <x-filament::input.wrapper :valid="! $errors->has('method')">
                        <x-filament::input.select wire:model="method">
                            <option value="direct">Send now (synchronous)</option>
                            <option value="queue">Through the queue</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                    @error('method') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <x-filament::button type="submit" icon="heroicon-m-paper-airplane" wire:target="sendEmail">
                    Send test email
                </x-filament::button>
            </div>
        </form>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Application log</x-slot>
        <x-slot name="description">The newest lines of storage/logs/laravel.log.</x-slot>

        <div class="grid gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <div class="w-32">
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model="logLines">
                            @foreach (\App\Livewire\Admin\DeveloperTools\EmailTool::LOG_LINE_OPTIONS as $option)
                                <option value="{{ $option }}">{{ $option }} lines</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <x-filament::button color="gray" icon="heroicon-m-arrow-path" wire:click="viewLogs" wire:target="viewLogs">
                    {{ $logs === null ? 'Load log' : 'Refresh' }}
                </x-filament::button>

                <x-filament::button
                    color="danger"
                    outlined
                    icon="heroicon-m-trash"
                    wire:click="clearLogs"
                    wire:confirm="Permanently empty the application log file?"
                    wire:target="clearLogs"
                >
                    Clear log file
                </x-filament::button>
            </div>

            @if ($logError)
                <p class="text-sm text-danger-600 dark:text-danger-400">{{ $logError }}</p>
            @elseif ($logs !== null)
                @if (count($logs) === 0)
                    <p class="text-sm text-gray-500 dark:text-gray-400">The log is empty.</p>
                @else
                    <pre class="max-h-96 overflow-auto rounded-lg bg-gray-950 p-4 font-mono text-xs leading-relaxed text-gray-200">@foreach ($logs as $line){{ $line }}
@endforeach</pre>
                @endif
            @endif
        </div>
    </x-filament::section>
</div>
