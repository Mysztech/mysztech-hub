<?php

namespace App\Providers;

use App\Broadcasting\TracedPusherBroadcaster;
use App\Events\DataChangeOnServer;
use App\Jobs\RecordPusherTriggerLog;
use App\Models\PusherTriggerLog;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Throwable;

/**
 * Captures every event the app fires that implements ShouldBroadcast
 * (ShouldBroadcastNow extends ShouldBroadcast, so both are covered) via a
 * wildcard listener, so any Pusher/Reverb trigger — not just the
 * DataChangeOnServer sync pipeline — is logged for the admin panel without
 * having to instrument each broadcast event individually.
 */
class PusherTriggerLogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Record pushes that throw. See TracedPusherBroadcaster for why this
        // has to happen in the driver rather than in the listener below.
        $this->callAfterResolving(BroadcastManager::class, function (BroadcastManager $manager): void {
            foreach (['reverb', 'pusher'] as $driver) {
                $manager->extend($driver, fn ($app, array $config) => new TracedPusherBroadcaster(
                    $manager->pusher($config),
                    $config['jsonp'] ?? false,
                ));
            }
        });

        Event::listen('*', function (string $eventName, array $data): void {
            $event = $data[0] ?? null;

            if (! $event instanceof ShouldBroadcast) {
                return;
            }

            try {
                $this->capture($event);
            } catch (Throwable $e) {
                // Never let logging a trigger break the trigger itself.
                Log::warning('Failed to capture pusher trigger log', [
                    'event' => get_class($event),
                    'error' => $e->getMessage(),
                ]);
            }
        });
    }

    private function capture(ShouldBroadcast $event): void
    {
        $channels = collect($event->broadcastOn())
            ->map(fn ($channel) => $channel instanceof Channel ? $channel->name : (string) $channel)
            ->values()
            ->all();

        $broadcastName = method_exists($event, 'broadcastAs')
            ? $event->broadcastAs()
            : class_basename($event);

        $payload = method_exists($event, 'broadcastWith') ? $event->broadcastWith() : [];

        // Data-sync broadcasts (DataChangeOnServer) already carry the
        // changed model's name in their payload — reuse it as the category
        // so e.g. Sale/Receipt/Item updates group naturally. Other broadcast
        // events fall back to their class name.
        $category = is_array($payload) && array_key_exists('modelName', $payload)
            ? (string) $payload['modelName']
            : class_basename($event);

        $arguments = [
            get_class($event),
            $broadcastName,
            $category,
            $channels,
            is_array($payload) ? $payload : [],
            $channels === [] ? PusherTriggerLog::STATUS_NO_CHANNELS : PusherTriggerLog::STATUS_TRIGGERED,
        ];

        // DataChangeOnServer only ever fires inside BroadcastDataChangeJob,
        // which is already a queue worker, so write the row inline instead of
        // queuing a second job per broadcast onto the default queue. Any other
        // broadcast event may fire from a web request, so it stays queued.
        if ($event instanceof DataChangeOnServer) {
            RecordPusherTriggerLog::dispatchSync(...$arguments);

            return;
        }

        RecordPusherTriggerLog::dispatch(...$arguments);
    }
}
