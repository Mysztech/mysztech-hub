<?php

namespace App\Http\Controllers;

use Exception;
use App\Events\TestEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Pusher\Pusher;

class PusherTestController extends Controller
{
    /**
     * Show the Pusher test page
     */
    public function index()
    {
        return view('pusher-test');
    }

    /**
     * Test Pusher connection and configuration
     */
    public function testConnection()
    {
        try {
            // Check if Pusher is configured
            $pusherConfig = config('broadcasting.connections.pusher');
            
            if (empty($pusherConfig['key']) || empty($pusherConfig['secret']) || empty($pusherConfig['app_id'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pusher configuration is incomplete. Please check your .env file.',
                    'config_status' => 'incomplete'
                ]);
            }

            // Test Pusher connection
            $pusher = new Pusher(
                $pusherConfig['key'],
                $pusherConfig['secret'],
                $pusherConfig['app_id'],
                $pusherConfig['options']
            );

            // Try to get channel info (this will test the connection)
            $channelInfo = $pusher->getChannelInfo('test-channel');
            
            return response()->json([
                'success' => true,
                'message' => 'Pusher connection successful!',
                'config_status' => 'complete',
                'channel_info' => $channelInfo,
                'pusher_config' => [
                    'key' => $pusherConfig['key'],
                    'cluster' => $pusherConfig['options']['cluster'] ?? 'mt1',
                    'host' => $pusherConfig['options']['host'] ?? null,
                    'port' => $pusherConfig['options']['port'] ?? 443,
                    'scheme' => $pusherConfig['options']['scheme'] ?? 'https'
                ]
            ]);

        } catch (Exception $e) {
            Log::error('Pusher connection test failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Pusher connection failed: ' . $e->getMessage(),
                'config_status' => 'error'
            ]);
        }
    }

    /**
     * Send a test notification
     */
    public function sendTestNotification(Request $request)
    {
        try {
            $message = $request->input('message', 'Test notification from server at ' . now()->format('H:i:s'));
            
            // Broadcast the test event
            event(new TestEvent($message));
            
            return response()->json([
                'success' => true,
                'message' => 'Test notification sent successfully!',
                'sent_message' => $message
            ]);

        } catch (Exception $e) {
            Log::error('Failed to send test notification: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to send notification: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get current broadcasting configuration
     */
    public function getBroadcastConfig()
    {
        return response()->json([
            'broadcast_driver' => config('broadcasting.default'),
            'pusher_config' => [
                'app_id' => config('broadcasting.connections.pusher.app_id'),
                'key' => config('broadcasting.connections.pusher.key'),
                'secret' => substr(config('broadcasting.connections.pusher.secret'), 0, 4) . '****',
                'cluster' => config('broadcasting.connections.pusher.options.cluster'),
                'host' => config('broadcasting.connections.pusher.options.host'),
                'port' => config('broadcasting.connections.pusher.options.port'),
                'scheme' => config('broadcasting.connections.pusher.options.scheme'),
            ],
            'env_vars' => [
                'BROADCAST_CONNECTION' => env('BROADCAST_CONNECTION'),
                'PUSHER_APP_ID' => env('PUSHER_APP_ID'),
                'PUSHER_APP_KEY' => env('PUSHER_APP_KEY'),
                'PUSHER_APP_SECRET' => env('PUSHER_APP_SECRET') ? 'Set' : 'Not Set',
                'PUSHER_APP_CLUSTER' => env('PUSHER_APP_CLUSTER'),
                'PUSHER_HOST' => env('PUSHER_HOST'),
                'PUSHER_PORT' => env('PUSHER_PORT'),
                'PUSHER_SCHEME' => env('PUSHER_SCHEME'),
            ]
        ]);
    }
}