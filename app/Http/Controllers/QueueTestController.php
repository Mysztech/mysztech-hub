<?php

namespace App\Http\Controllers;

use Exception;
use App\Jobs\TestQueueJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;

class QueueTestController extends Controller
{
    public function index()
    {
        return view('queue-test.index');
    }

    public function getQueueInfo()
    {
        $currentConnection = config('queue.default');

        $info = [
            'current_connection' => $currentConnection,
        ];

        // Test Redis connection
        try {
            Redis::ping();
            $info['redis_status'] = 'connected';
            $info['redis_info'] = [
                'host' => config('database.redis.default.host'),
                'port' => config('database.redis.default.port'),
                'database' => config('database.redis.default.database', 0),
            ];
        } catch (Exception $e) {
            $info['redis_status'] = 'failed';
            $info['redis_error'] = $e->getMessage();
        }

        return response()->json($info);
    }

    public function dispatchTestJob(Request $request)
    {
        $testId = Str::uuid()->toString();
        $message = $request->input('message', 'Test Queue Job');
        $delay = (int) $request->input('delay', 0);
        $queue = $request->input('queue', 'default');

        try {
            $job = new TestQueueJob($testId, $message, $delay);

            if ($queue !== 'default') {
                $job->onQueue($queue);
            }

            dispatch($job);

            return response()->json([
                'success' => true,
                'test_id' => $testId,
                'message' => 'Job dispatched successfully',
                'queue_connection' => config('queue.default'),
                'queue_name' => $queue,
                'delay' => $delay,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getTestResult($testId)
    {
        $result = Cache::get("queue_test_result_{$testId}");

        if (!$result) {
            return response()->json([
                'found' => false,
                'message' => 'Test result not found or job not yet processed',
            ]);
        }

        return response()->json([
            'found' => true,
            'result' => $result,
        ]);
    }

    public function switchToRedis()
    {
        try {
            // Update the environment file to use Redis
            $envPath = base_path('.env');
            $envContent = file_get_contents($envPath);

            $envContent = preg_replace(
                '/^QUEUE_CONNECTION=.*/m',
                'QUEUE_CONNECTION=redis',
                $envContent
            );

            file_put_contents($envPath, $envContent);

            // Clear config cache
            Artisan::call('config:clear');

            return response()->json([
                'success' => true,
                'message' => 'Queue connection switched to Redis',
                'new_connection' => 'redis',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getQueueStats()
    {
        $currentConnection = config('queue.default');
        $stats = [
            'connection' => $currentConnection,
            'timestamp' => now()->toDateTimeString(),
        ];

        try {
            if ($currentConnection === 'redis') {
                // Get Redis queue stats
                $redis = Redis::connection(config('queue.connections.redis.connection', 'default'));
                $queueName = config('queue.connections.redis.queue', 'default');

                $stats['redis'] = [
                    'queue_length' => $redis->llen("queues:{$queueName}"),
                    'delayed_jobs' => $redis->zcard("queues:{$queueName}:delayed"),
                    'reserved_jobs' => $redis->zcard("queues:{$queueName}:reserved"),
                ];
            }
        } catch (Exception $e) {
            $stats['error'] = $e->getMessage();
        }

        return response()->json($stats);
    }

    public function clearFailedJobs()
    {
        try {
            Artisan::call('queue:flush');

            return response()->json([
                'success' => true,
                'message' => 'Failed jobs cleared successfully',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
