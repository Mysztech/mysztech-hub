<?php

namespace App\Livewire\Admin\DeveloperTools;

use App\Jobs\TestQueueJob;
use App\Livewire\Admin\DeveloperTools\Concerns\IsDeveloperTool;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * Dispatches TestQueueJob onto the configured queue and shows whether a
 * worker picked it up, plus connection/queue-size diagnostics.
 */
class QueueTool extends Component
{
    use IsDeveloperTool;

    /** How many dispatched test jobs to keep listing. */
    private const MAX_TRACKED_JOBS = 20;

    public string $message = 'Test Queue Job';

    public string $queueName = 'default';

    public int $delay = 0;

    public int $count = 1;

    public bool $autoRefresh = false;

    /**
     * @var array<int, array{id: string, queue: string, dispatched_at: string}>
     */
    #[Locked]
    public array $dispatched = [];

    /**
     * @var array{connection: string, redis: array<string, mixed>, size: int|null, size_error: string|null}
     */
    #[Locked]
    public array $status = [];

    public function mount(): void
    {
        $this->refreshStatus();
    }

    /**
     * Not part of render(): pinging Redis / counting a queue is a network call
     * that can hang, so it only runs on mount, on demand, or while polling.
     */
    public function refreshStatus(): void
    {
        $status = [
            'connection' => (string) config('queue.default'),
            'redis' => [],
            'size' => null,
            'size_error' => null,
        ];

        try {
            Redis::ping();
            $status['redis'] = [
                'status' => 'connected',
                'host' => config('database.redis.default.host'),
                'port' => config('database.redis.default.port'),
                'database' => config('database.redis.default.database', 0),
            ];
        } catch (Throwable $e) {
            $status['redis'] = ['status' => 'unavailable', 'error' => $e->getMessage()];
        }

        try {
            $status['size'] = Queue::size($this->queueName ?: 'default');
        } catch (Throwable $e) {
            $status['size_error'] = $e->getMessage();
        }

        $this->status = $status;
    }

    public function dispatchJobs(): void
    {
        $this->validate([
            'message' => ['required', 'string', 'max:255'],
            'queueName' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/'],
            'delay' => ['integer', 'min:0', 'max:3600'],
            'count' => ['integer', 'min:1', 'max:50'],
        ]);

        $tracked = [];

        try {
            for ($i = 0; $i < $this->count; $i++) {
                $testId = Str::uuid()->toString();
                $job = new TestQueueJob($testId, $this->message, $this->delay);

                if ($this->queueName !== 'default') {
                    $job->onQueue($this->queueName);
                }

                dispatch($job);

                $tracked[] = [
                    'id' => $testId,
                    'queue' => $this->queueName,
                    'dispatched_at' => now()->toDateTimeString(),
                ];
            }
        } catch (Throwable $e) {
            Notification::make()->danger()->title('Failed to dispatch job')->body($e->getMessage())->send();
        }

        $this->dispatched = array_slice(array_merge(array_reverse($tracked), $this->dispatched), 0, self::MAX_TRACKED_JOBS);

        if ($tracked !== []) {
            Notification::make()
                ->success()
                ->title(count($tracked).' job(s) dispatched')
                ->body('Connection: '.config('queue.default').' — a worker must be running to process them.')
                ->send();
        }

        $this->refreshStatus();
    }

    /**
     * Rewrites QUEUE_CONNECTION in the .env file and clears the config cache.
     */
    public function switchToRedis(): void
    {
        try {
            $envPath = base_path('.env');

            file_put_contents($envPath, preg_replace(
                '/^QUEUE_CONNECTION=.*/m',
                'QUEUE_CONNECTION=redis',
                file_get_contents($envPath),
            ));

            Artisan::call('config:clear');

            Notification::make()->success()->title('Queue connection switched to Redis')->send();
        } catch (Throwable $e) {
            Notification::make()->danger()->title('Could not switch queue connection')->body($e->getMessage())->send();
        }

        $this->refreshStatus();
    }

    public function flushFailedJobs(): void
    {
        try {
            Artisan::call('queue:flush');

            Notification::make()->success()->title('Failed jobs cleared')->send();
        } catch (Throwable $e) {
            Notification::make()->danger()->title('Could not clear failed jobs')->body($e->getMessage())->send();
        }
    }

    public function render(): View
    {
        $jobs = array_map(fn (array $job) => $job + [
            'result' => Cache::get("queue_test_result_{$job['id']}"),
        ], $this->dispatched);

        return view('filament.admin.developer-tools.queue-tool', [
            'jobs' => $jobs,
            'completed' => count(array_filter($jobs, fn (array $job) => ($job['result']['status'] ?? null) === 'completed')),
        ]);
    }
}
