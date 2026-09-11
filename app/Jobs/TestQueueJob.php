<?php

namespace App\Jobs;

use Throwable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class TestQueueJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 60;
    public $tries = 3;

    protected $testId;
    protected $message;
    protected $delaySeconds;

    /**
     * Create a new job instance.
     */
    public function __construct($testId, $message = 'Test Queue Job', $delaySeconds = 0)
    {
        $this->testId = $testId;
        $this->message = $message;
        $this->delaySeconds = $delaySeconds;

        if ($delaySeconds > 0) {
            $this->delay($delaySeconds);
        }
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $startTime = now();

        // Log the job execution
        Log::info("Queue Test Job Started", [
            'test_id' => $this->testId,
            'message' => $this->message,
            'queue' => $this->queue,
            'connection' => config('queue.default'),
            'started_at' => $startTime->toDateTimeString()
        ]);

        // Simulate some work
        sleep(2);

        $endTime = now();
        $duration = $endTime->diffInSeconds($startTime);

        // Store result in cache for retrieval
        $result = [
            'test_id' => $this->testId,
            'message' => $this->message,
            'queue_connection' => config('queue.default'),
            'queue_name' => $this->queue ?? 'default',
            'started_at' => $startTime->toDateTimeString(),
            'completed_at' => $endTime->toDateTimeString(),
            'duration_seconds' => $duration,
            'status' => 'completed',
            'worker_pid' => getmypid(),
            'memory_usage' => memory_get_usage(true),
        ];

        Cache::put("queue_test_result_{$this->testId}", $result, 3600); // Store for 1 hour

        Log::info("Queue Test Job Completed", $result);
    }

    /**
     * Handle a job failure.
     */
    public function failed(Throwable $exception): void
    {
        $result = [
            'test_id' => $this->testId,
            'message' => $this->message,
            'queue_connection' => config('queue.default'),
            'status' => 'failed',
            'error' => $exception->getMessage(),
            'failed_at' => now()->toDateTimeString(),
        ];

        Cache::put("queue_test_result_{$this->testId}", $result, 3600);

        Log::error("Queue Test Job Failed", $result);
    }
}
