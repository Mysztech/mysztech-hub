<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Redis Queue Test - {{ config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
</head>

<body class="bg-gray-100 min-h-screen py-8">
    <div class="max-w-5xl mx-auto px-4" x-data="queueTest()">
        <div class="bg-white rounded-lg shadow-lg p-6">
            <h1 class="text-3xl font-bold text-gray-800 mb-6">Redis Queue Test</h1>

            <!-- Status Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <h3 class="font-semibold text-blue-800">Current Connection</h3>
                    <p x-text="queueInfo.current_connection" class="text-blue-600 font-mono">Loading...</p>
                </div>
                <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                    <h3 class="font-semibold text-green-800">Redis Status</h3>
                    <p x-text="queueInfo.redis_status" class="text-green-600 capitalize">Checking...</p>
                </div>
                <div class="bg-purple-50 border border-purple-200 rounded-lg p-4">
                    <h3 class="font-semibold text-purple-800">Jobs Dispatched</h3>
                    <p x-text="jobsDispatched" class="text-purple-600 text-2xl font-bold">0</p>
                </div>
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                    <h3 class="font-semibold text-yellow-800">Jobs Completed</h3>
                    <p x-text="jobsCompleted" class="text-yellow-600 text-2xl font-bold">0</p>
                </div>
            </div>

            <!-- Switch to Redis Button -->
            <div x-show="queueInfo.current_connection !== 'redis'" class="bg-orange-50 border border-orange-200 rounded-lg p-4 mb-6">
                <h3 class="font-semibold text-orange-800 mb-2">Switch to Redis Queue</h3>
                <p class="text-orange-700 text-sm mb-3">Currently using <span x-text="queueInfo.current_connection"></span> queue. Switch to Redis for testing.</p>
                <button @click="switchToRedis()"
                    class="bg-orange-500 hover:bg-orange-600 text-white px-4 py-2 rounded-lg transition-colors">
                    Switch to Redis
                </button>
            </div>

            <!-- Redis Info -->
            <div x-show="queueInfo.redis_info" class="bg-gray-50 rounded-lg p-4 mb-6">
                <h3 class="font-semibold text-gray-800 mb-3">Redis Configuration</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm text-gray-600">
                    <div><strong>Host:</strong> <span x-text="queueInfo.redis_info?.host"></span></div>
                    <div><strong>Port:</strong> <span x-text="queueInfo.redis_info?.port"></span></div>
                    <div><strong>Database:</strong> <span x-text="queueInfo.redis_info?.database"></span></div>
                </div>
            </div>

            <!-- Redis Error -->
            <div x-show="queueInfo.redis_status === 'failed'" class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
                <h3 class="font-semibold text-red-800 mb-2">Redis Connection Error</h3>
                <p class="text-red-700 text-sm" x-text="queueInfo.redis_error"></p>
            </div>

            <!-- Test Controls -->
            <div class="bg-white border border-gray-200 rounded-lg p-4 mb-6">
                <h3 class="font-semibold text-gray-800 mb-4">Dispatch Test Jobs</h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Test Message</label>
                        <input type="text" x-model="testMessage"
                            placeholder="Enter test message..."
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Queue Name</label>
                        <input type="text" x-model="queueName"
                            placeholder="default"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Delay (seconds)</label>
                        <input type="number" x-model="delay" min="0" max="300"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Number of Jobs</label>
                        <input type="number" x-model="jobCount" min="1" max="10"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="flex flex-wrap gap-3">
                    <button @click="dispatchSingleJob()"
                        :disabled="isDispatching"
                        class="bg-blue-500 hover:bg-blue-600 disabled:bg-gray-400 text-white px-4 py-2 rounded-lg transition-colors">
                        <span x-show="!isDispatching">Dispatch Single Job</span>
                        <span x-show="isDispatching">Dispatching...</span>
                    </button>
                    <button @click="dispatchMultipleJobs()"
                        :disabled="isDispatching"
                        class="bg-green-500 hover:bg-green-600 disabled:bg-gray-400 text-white px-4 py-2 rounded-lg transition-colors">
                        <span x-show="!isDispatching">Dispatch Multiple Jobs</span>
                        <span x-show="isDispatching">Dispatching...</span>
                    </button>
                    <button @click="refreshStats()"
                        class="bg-purple-500 hover:bg-purple-600 text-white px-4 py-2 rounded-lg transition-colors">
                        Refresh Stats
                    </button>
                    <button @click="clearFailedJobs()"
                        class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg transition-colors">
                        Clear Failed Jobs
                    </button>
                </div>
            </div>

            <!-- Queue Statistics -->
            <div x-show="queueStats && queueStats.redis" class="bg-gray-50 rounded-lg p-4 mb-6">
                <h3 class="font-semibold text-gray-800 mb-3">Redis Queue Statistics</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                    <div class="bg-white p-3 rounded-sm">
                        <div class="font-medium text-gray-700">Queue Length</div>
                        <div class="text-2xl font-bold text-blue-600" x-text="queueStats.redis?.queue_length || 0"></div>
                    </div>
                    <div class="bg-white p-3 rounded-sm">
                        <div class="font-medium text-gray-700">Delayed Jobs</div>
                        <div class="text-2xl font-bold text-yellow-600" x-text="queueStats.redis?.delayed_jobs || 0"></div>
                    </div>
                    <div class="bg-white p-3 rounded-sm">
                        <div class="font-medium text-gray-700">Reserved Jobs</div>
                        <div class="text-2xl font-bold text-green-600" x-text="queueStats.redis?.reserved_jobs || 0"></div>
                    </div>
                </div>
                <div class="mt-2 text-xs text-gray-500">
                    Last updated: <span x-text="queueStats.timestamp"></span>
                </div>
            </div>

            <!-- Dispatched Jobs -->
            <div class="bg-white border border-gray-200 rounded-lg p-4 mb-6">
                <h3 class="font-semibold text-gray-800 mb-3">Dispatched Jobs</h3>
                <div x-show="dispatchedJobs.length === 0" class="text-gray-500 text-sm">
                    No jobs dispatched yet
                </div>
                <div class="space-y-2 max-h-64 overflow-y-auto">
                    <template x-for="job in dispatchedJobs" :key="job.test_id">
                        <div class="bg-gray-50 border rounded-sm p-3">
                            <div class="flex justify-between items-start">
                                <div class="flex-1">
                                    <div class="font-medium text-gray-800" x-text="job.message"></div>
                                    <div class="text-sm text-gray-600">
                                        ID: <span class="font-mono" x-text="job.test_id"></span>
                                    </div>
                                    <div class="text-sm text-gray-600">
                                        Queue: <span x-text="job.queue_name"></span>
                                        <span x-show="job.delay > 0"> | Delay: <span x-text="job.delay"></span>s</span>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <button @click="checkJobResult(job.test_id)"
                                        class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded-sm text-sm">
                                        Check Result
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Job Results -->
            <div x-show="jobResults.length > 0" class="bg-white border border-gray-200 rounded-lg p-4 mb-6">
                <h3 class="font-semibold text-gray-800 mb-3">Job Results</h3>
                <div class="space-y-3 max-h-64 overflow-y-auto">
                    <template x-for="result in jobResults" :key="result.test_id">
                        <div class="border rounded-sm p-3"
                            :class="result.status === 'completed' ? 'bg-green-50 border-green-200' : 
                                     result.status === 'failed' ? 'bg-red-50 border-red-200' : 
                                     'bg-gray-50 border-gray-200'">
                            <div class="flex justify-between items-start">
                                <div class="flex-1">
                                    <div class="font-medium"
                                        :class="result.status === 'completed' ? 'text-green-800' : 
                                                result.status === 'failed' ? 'text-red-800' : 'text-gray-800'"
                                        x-text="result.message"></div>
                                    <div class="text-sm text-gray-600 mt-1">
                                        <div>Status: <span class="font-medium capitalize" x-text="result.status"></span></div>
                                        <div x-show="result.started_at">Started: <span x-text="result.started_at"></span></div>
                                        <div x-show="result.completed_at">Completed: <span x-text="result.completed_at"></span></div>
                                        <div x-show="result.duration_seconds">Duration: <span x-text="result.duration_seconds"></span>s</div>
                                        <div x-show="result.error" class="text-red-600">Error: <span x-text="result.error"></span></div>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <span class="px-2 py-1 rounded-sm text-xs font-medium"
                                        :class="result.status === 'completed' ? 'bg-green-100 text-green-800' : 
                                                 result.status === 'failed' ? 'bg-red-100 text-red-800' : 
                                                 'bg-gray-100 text-gray-800'"
                                        x-text="result.status.toUpperCase()">
                                    </span>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Instructions -->
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                <h3 class="font-semibold text-blue-800 mb-2">How to Test</h3>
                <ol class="text-blue-700 text-sm space-y-1 list-decimal list-inside">
                    <li>Make sure Redis is running and connected (check status above)</li>
                    <li>If not using Redis, click "Switch to Redis" button</li>
                    <li>Dispatch a test job using the buttons above</li>
                    <li><strong>Important:</strong> Start a queue worker in terminal: <code class="bg-blue-100 px-1 rounded-sm">php artisan queue:work redis</code></li>
                    <li>Click "Check Result" to see if the job was processed</li>
                    <li>Monitor the Redis queue statistics to see job processing</li>
                </ol>
            </div>
        </div>
    </div>

    <script>
        function queueTest() {
            return {
                queueInfo: {},
                queueStats: null,
                testMessage: 'Test Redis queue job at ' + new Date().toLocaleTimeString(),
                queueName: 'default',
                delay: 0,
                jobCount: 1,
                isDispatching: false,
                jobsDispatched: 0,
                jobsCompleted: 0,
                dispatchedJobs: [],
                jobResults: [],

                init() {
                    this.loadQueueInfo();
                    this.refreshStats();
                },

                async loadQueueInfo() {
                    try {
                        const response = await fetch('/queue-test/info');
                        this.queueInfo = await response.json();
                    } catch (error) {
                        console.error('Failed to load queue info:', error);
                    }
                },

                async refreshStats() {
                    try {
                        const response = await fetch('/queue-test/stats');
                        this.queueStats = await response.json();
                    } catch (error) {
                        console.error('Failed to refresh stats:', error);
                    }
                },

                async switchToRedis() {
                    try {
                        const response = await fetch('/queue-test/switch-redis', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                            }
                        });

                        const result = await response.json();
                        if (result.success) {
                            await this.loadQueueInfo();
                            await this.refreshStats();
                        } else {
                            alert('Failed to switch to Redis: ' + result.error);
                        }
                    } catch (error) {
                        alert('Error switching to Redis: ' + error.message);
                    }
                },

                async dispatchSingleJob() {
                    await this.dispatchJobs(1);
                },

                async dispatchMultipleJobs() {
                    await this.dispatchJobs(this.jobCount);
                },

                async dispatchJobs(count) {
                    this.isDispatching = true;

                    try {
                        for (let i = 0; i < count; i++) {
                            const message = count > 1 ?
                                `${this.testMessage} (${i + 1}/${count})` :
                                this.testMessage;

                            const response = await fetch('/queue-test/dispatch', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                                },
                                body: JSON.stringify({
                                    message: message,
                                    queue: this.queueName || 'default',
                                    delay: this.delay
                                })
                            });

                            const result = await response.json();
                            if (result.success) {
                                this.dispatchedJobs.unshift(result);
                                this.jobsDispatched++;
                            } else {
                                alert('Failed to dispatch job: ' + result.error);
                            }

                            // Small delay between dispatches
                            if (i < count - 1) {
                                await new Promise(resolve => setTimeout(resolve, 100));
                            }
                        }

                        await this.refreshStats();
                    } catch (error) {
                        alert('Error dispatching jobs: ' + error.message);
                    } finally {
                        this.isDispatching = false;
                    }
                },

                async checkJobResult(testId) {
                    try {
                        const response = await fetch(`/queue-test/result/${testId}`);
                        const result = await response.json();

                        if (result.found) {
                            // Update or add result
                            const existingIndex = this.jobResults.findIndex(r => r.test_id === testId);
                            if (existingIndex >= 0) {
                                this.jobResults[existingIndex] = result.result;
                            } else {
                                this.jobResults.unshift(result.result);
                            }

                            if (result.result.status === 'completed') {
                                this.jobsCompleted++;
                            }
                        } else {
                            alert('Job result not found - job may not be processed yet');
                        }
                    } catch (error) {
                        alert('Error checking job result: ' + error.message);
                    }
                },

                async clearFailedJobs() {
                    try {
                        const response = await fetch('/queue-test/clear-failed', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                            }
                        });

                        const result = await response.json();
                        if (result.success) {
                            await this.refreshStats();
                            alert('Failed jobs cleared successfully');
                        } else {
                            alert('Failed to clear jobs: ' + result.error);
                        }
                    } catch (error) {
                        alert('Error clearing failed jobs: ' + error.message);
                    }
                }
            }
        }
    </script>
</body>

</html>