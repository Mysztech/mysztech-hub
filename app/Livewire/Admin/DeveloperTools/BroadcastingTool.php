<?php

namespace App\Livewire\Admin\DeveloperTools;

use App\Events\TestEvent;
use App\Livewire\Admin\DeveloperTools\Concerns\IsDeveloperTool;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Pusher\Pusher;
use Throwable;

/**
 * Checks the Reverb (Pusher-protocol) broadcasting setup from both ends:
 * the server (config, a real API call, sending an event) and the browser
 * (the panel's own Echo client receiving it).
 */
class BroadcastingTool extends Component
{
    use IsDeveloperTool;

    /** Seconds before the server-side connection test gives up. */
    private const CONNECTION_TIMEOUT = 10;

    public string $message = 'Test broadcast from the admin panel';

    /**
     * @var array{success: bool, message: string}|null
     */
    #[Locked]
    public ?array $connectionResult = null;

    public function testConnection(): void
    {
        $this->connectionResult = $this->runConnectionTest();
    }

    public function sendTestBroadcast(): void
    {
        $this->validate(['message' => ['required', 'string', 'max:255']]);

        try {
            event(new TestEvent($this->message));

            Notification::make()
                ->success()
                ->title('Test broadcast dispatched')
                ->body('It is queued like any broadcast, so a queue worker must be running for it to go out.')
                ->send();
        } catch (Throwable $e) {
            Notification::make()->danger()->title('Failed to dispatch the broadcast')->body($e->getMessage())->send();
        }
    }

    public function render(): View
    {
        $driver = (string) config('broadcasting.default');
        $connection = (array) config("broadcasting.connections.{$driver}", []);
        $options = (array) ($connection['options'] ?? []);
        $secret = (string) ($connection['secret'] ?? '');
        $echo = (array) config('filament.broadcasting.echo', []);

        return view('filament.admin.developer-tools.broadcasting-tool', [
            'driver' => $driver,
            'server' => [
                'Driver' => $connection['driver'] ?? null,
                'App ID' => $connection['app_id'] ?? null,
                'Key' => $connection['key'] ?? null,
                'Secret' => $secret === '' ? null : substr($secret, 0, 4).'****',
                'Host' => $options['host'] ?? null,
                'Port' => $options['port'] ?? null,
                'Scheme' => $options['scheme'] ?? null,
            ],
            'client' => [
                'Broadcaster' => $echo['broadcaster'] ?? null,
                'Key' => $echo['key'] ?? null,
                'Host' => $echo['wsHost'] ?? null,
                'Port' => $echo['wssPort'] ?? null,
                'Force TLS' => isset($echo['forceTLS']) ? ($echo['forceTLS'] ? 'yes' : 'no') : null,
            ],
        ]);
    }

    /**
     * @return array{success: bool, message: string}
     */
    protected function runConnectionTest(): array
    {
        $driver = (string) config('broadcasting.default');
        $connection = (array) config("broadcasting.connections.{$driver}", []);

        if (! in_array($connection['driver'] ?? null, ['reverb', 'pusher'], true)) {
            return [
                'success' => false,
                'message' => "The default broadcast connection is \"{$driver}\", not Reverb. Set BROADCAST_CONNECTION=reverb.",
            ];
        }

        foreach (['key', 'secret', 'app_id'] as $required) {
            if (empty($connection[$required])) {
                return [
                    'success' => false,
                    'message' => 'The connection is incomplete: REVERB_APP_ID, REVERB_APP_KEY and REVERB_APP_SECRET must all be set.',
                ];
            }
        }

        try {
            $pusher = new Pusher(
                $connection['key'],
                $connection['secret'],
                $connection['app_id'],
                ($connection['options'] ?? []) + ['timeout' => self::CONNECTION_TIMEOUT],
            );

            // Any authenticated API call proves host, TLS and credentials work.
            $pusher->getChannelInfo('test-channel');

            return ['success' => true, 'message' => "Connected to the \"{$driver}\" server and authenticated."];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
