<div class="grid gap-y-6" @if ($autoRefresh) wire:poll.5s="refreshStatus" @endif>
    <x-filament::section>
        <x-slot name="heading">Queue status</x-slot>
        <x-slot name="description">Checked when this tab loads, when you refresh, and every 5 seconds while auto-refresh is on.</x-slot>

        <x-slot name="afterHeader">
            <div class="flex items-center gap-3">
                <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                    <x-filament::input.checkbox wire:model.live="autoRefresh" />
                    Auto-refresh
                </label>

                <x-filament::button size="sm" color="gray" icon="heroicon-m-arrow-path" wire:click="refreshStatus" wire:target="refreshStatus">
                    Refresh
                </x-filament::button>
            </div>
        </x-slot>

        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Queue connection</dt>
                <dd class="mt-1 font-mono text-sm font-medium text-gray-950 dark:text-white">{{ $status['connection'] ?? '—' }}</dd>
            </div>

            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Redis</dt>
                <dd class="mt-1">
                    @if (($status['redis']['status'] ?? null) === 'connected')
                        <x-filament::badge color="success" class="inline-flex">connected</x-filament::badge>
                        <span class="ms-1 font-mono text-xs text-gray-500 dark:text-gray-400">
                            {{ $status['redis']['host'] }}:{{ $status['redis']['port'] }}/{{ $status['redis']['database'] }}
                        </span>
                    @else
                        <x-filament::badge color="gray" class="inline-flex">not available</x-filament::badge>
                    @endif
                </dd>
            </div>

            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Jobs waiting in "{{ $queueName ?: 'default' }}"</dt>
                <dd class="mt-1 font-mono text-sm font-medium text-gray-950 dark:text-white">
                    {{ $status['size'] ?? '—' }}
                </dd>
            </div>

            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Test jobs completed</dt>
                <dd class="mt-1 font-mono text-sm font-medium text-gray-950 dark:text-white">
                    {{ $completed }} / {{ count($jobs) }}
                </dd>
            </div>
        </dl>

        @if (! empty($status['size_error']))
            <p class="mt-3 text-sm text-danger-600 dark:text-danger-400">Could not read queue size: {{ $status['size_error'] }}</p>
        @endif

        @if (($status['redis']['status'] ?? null) === 'unavailable')
            <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">Redis error: {{ $status['redis']['error'] }}</p>
        @endif
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Dispatch test jobs</x-slot>
        <x-slot name="description">Each job sleeps for 2 seconds and records the result, so you can confirm a worker is consuming the queue.</x-slot>

        <form wire:submit="dispatchJobs" class="grid gap-4">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-gray-950 dark:text-white">Message</label>
                    <x-filament::input.wrapper :valid="! $errors->has('message')">
                        <x-filament::input type="text" wire:model="message" />
                    </x-filament::input.wrapper>
                    @error('message') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-950 dark:text-white">Queue name</label>
                    <x-filament::input.wrapper :valid="! $errors->has('queueName')">
                        <x-filament::input type="text" wire:model.blur="queueName" placeholder="default" />
                    </x-filament::input.wrapper>
                    @error('queueName') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-950 dark:text-white">Delay (s)</label>
                        <x-filament::input.wrapper :valid="! $errors->has('delay')">
                            <x-filament::input type="number" min="0" max="3600" wire:model="delay" />
                        </x-filament::input.wrapper>
                        @error('delay') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-950 dark:text-white">Jobs</label>
                        <x-filament::input.wrapper :valid="! $errors->has('count')">
                            <x-filament::input type="number" min="1" max="50" wire:model="count" />
                        </x-filament::input.wrapper>
                        @error('count') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <x-filament::button type="submit" icon="heroicon-m-paper-airplane" wire:target="dispatchJobs">
                    Dispatch
                </x-filament::button>

                <x-filament::button
                    color="danger"
                    outlined
                    icon="heroicon-m-trash"
                    wire:click="flushFailedJobs"
                    wire:confirm="Permanently delete ALL failed jobs?"
                    wire:target="flushFailedJobs"
                >
                    Clear failed jobs
                </x-filament::button>

                <x-filament::button
                    color="warning"
                    outlined
                    icon="heroicon-m-server-stack"
                    wire:click="switchToRedis"
                    wire:confirm="This rewrites QUEUE_CONNECTION in the .env file to redis and clears the config cache. Continue?"
                    wire:target="switchToRedis"
                >
                    Switch .env to Redis
                </x-filament::button>
            </div>
        </form>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Dispatched jobs</x-slot>
        <x-slot name="description">Results are stored in the cache for one hour by the worker. Turn on auto-refresh to watch them complete.</x-slot>

        @if (count($jobs) === 0)
            <p class="text-sm text-gray-500 dark:text-gray-400">No test jobs dispatched yet.</p>
        @else
            <div class="overflow-x-auto rounded-lg ring-1 ring-gray-950/10 dark:ring-white/20">
                <table class="w-full divide-y divide-gray-200 text-start text-sm dark:divide-white/10">
                    <thead class="bg-gray-50 dark:bg-white/5">
                        <tr>
                            <th class="px-3 py-2 text-start font-semibold text-gray-950 dark:text-white">Job</th>
                            <th class="px-3 py-2 text-start font-semibold text-gray-950 dark:text-white">Queue</th>
                            <th class="px-3 py-2 text-start font-semibold text-gray-950 dark:text-white">Dispatched</th>
                            <th class="px-3 py-2 text-start font-semibold text-gray-950 dark:text-white">Status</th>
                            <th class="px-3 py-2 text-start font-semibold text-gray-950 dark:text-white">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                        @foreach ($jobs as $job)
                            @php($result = $job['result'])
                            <tr wire:key="job-{{ $job['id'] }}">
                                <td class="px-3 py-2 font-mono text-xs text-gray-950 dark:text-white">{{ \Illuminate\Support\Str::limit($job['id'], 13, '') }}</td>
                                <td class="px-3 py-2 font-mono text-xs text-gray-600 dark:text-gray-300">{{ $job['queue'] }}</td>
                                <td class="px-3 py-2 text-gray-600 dark:text-gray-300">{{ $job['dispatched_at'] }}</td>
                                <td class="px-3 py-2">
                                    @if (! $result)
                                        <x-filament::badge color="gray" class="inline-flex">waiting</x-filament::badge>
                                    @elseif (($result['status'] ?? null) === 'completed')
                                        <x-filament::badge color="success" class="inline-flex">completed</x-filament::badge>
                                    @else
                                        <x-filament::badge color="danger" class="inline-flex">failed</x-filament::badge>
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-xs text-gray-600 dark:text-gray-300">
                                    @if ($result && ($result['status'] ?? null) === 'completed')
                                        {{ $result['duration_seconds'] }}s · worker pid {{ $result['worker_pid'] }} · {{ $result['queue_connection'] }}
                                    @elseif ($result)
                                        {{ $result['error'] ?? 'Unknown error' }}
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</div>
