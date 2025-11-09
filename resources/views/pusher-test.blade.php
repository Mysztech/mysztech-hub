<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pusher/Broadcasting Test - {{ config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <script src="https://unpkg.com/laravel-echo@1.15.3/dist/echo.iife.js"></script>
</head>
<body class="bg-gray-100 min-h-screen py-8">
    <div class="max-w-4xl mx-auto px-4">
        <div class="bg-white rounded-lg shadow-lg p-6">
            <h1 class="text-3xl font-bold text-gray-800 mb-6">Broadcasting Connection Test</h1>
            
            <!-- Status Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <h3 class="font-semibold text-blue-800">Connection Status</h3>
                    <p id="connection-status" class="text-blue-600">Checking...</p>
                </div>
                <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                    <h3 class="font-semibold text-green-800">Messages Received</h3>
                    <p id="message-count" class="text-green-600 text-2xl font-bold">0</p>
                </div>
                <div class="bg-purple-50 border border-purple-200 rounded-lg p-4">
                    <h3 class="font-semibold text-purple-800">Broadcasting Driver</h3>
                    <p id="broadcast-driver" class="text-purple-600">{{ config('broadcasting.default') }}</p>
                </div>
            </div>

            <!-- Configuration Display -->
            <div class="bg-gray-50 rounded-lg p-4 mb-6">
                <h3 class="font-semibold text-gray-800 mb-3">Current Configuration</h3>
                <div id="config-display" class="text-sm text-gray-600">
                    Loading configuration...
                </div>
            </div>

            <!-- Test Controls -->
            <div class="space-y-4 mb-6">
                <div class="flex flex-wrap gap-3">
                    <button id="test-connection" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg transition-colors">
                        Test Connection
                    </button>
                    <button id="send-notification" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg transition-colors">
                        Send Test Notification
                    </button>
                    <button id="clear-logs" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg transition-colors">
                        Clear Logs
                    </button>
                </div>
                
                <div class="flex gap-3">
                    <input type="text" id="custom-message" placeholder="Custom test message..." 
                           class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    <button id="send-custom" class="bg-purple-500 hover:bg-purple-600 text-white px-4 py-2 rounded-lg transition-colors">
                        Send Custom
                    </button>
                </div>
            </div>

            <!-- Logs -->
            <div class="bg-black rounded-lg p-4 h-64 overflow-y-auto">
                <h3 class="text-green-400 font-semibold mb-2">Real-time Logs</h3>
                <div id="logs" class="text-green-300 text-sm font-mono space-y-1">
                    <div class="text-gray-400">Waiting for events...</div>
                </div>
            </div>

            <!-- Received Messages -->
            <div class="mt-6">
                <h3 class="font-semibold text-gray-800 mb-3">Received Messages</h3>
                <div id="messages" class="space-y-2 max-h-48 overflow-y-auto">
                    <div class="text-gray-500 text-sm">No messages received yet</div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Global variables
        let messageCount = 0;
        let echo = null;
        let pusher = null;

        // DOM elements
        const connectionStatus = document.getElementById('connection-status');
        const messageCountEl = document.getElementById('message-count');
        const configDisplay = document.getElementById('config-display');
        const logsEl = document.getElementById('logs');
        const messagesEl = document.getElementById('messages');

        // Utility functions
        function addLog(message, type = 'info') {
            const timestamp = new Date().toLocaleTimeString();
            const colors = {
                info: 'text-green-300',
                error: 'text-red-300',
                warning: 'text-yellow-300',
                success: 'text-blue-300'
            };
            
            const logEntry = document.createElement('div');
            logEntry.className = colors[type] || colors.info;
            logEntry.textContent = `[${timestamp}] ${message}`;
            
            logsEl.appendChild(logEntry);
            logsEl.scrollTop = logsEl.scrollHeight;
        }

        function addMessage(data) {
            messageCount++;
            messageCountEl.textContent = messageCount;
            
            const messageEl = document.createElement('div');
            messageEl.className = 'bg-green-50 border border-green-200 rounded-sm p-3';
            messageEl.innerHTML = `
                <div class="font-semibold text-green-800">Message #${messageCount}</div>
                <div class="text-green-600">${data.message || 'No message content'}</div>
                <div class="text-xs text-green-500 mt-1">Received at: ${data.timestamp || new Date().toLocaleString()}</div>
            `;
            
            if (messagesEl.firstChild && messagesEl.firstChild.textContent.includes('No messages')) {
                messagesEl.innerHTML = '';
            }
            
            messagesEl.insertBefore(messageEl, messagesEl.firstChild);
        }

        function updateConnectionStatus(status, color = 'blue') {
            connectionStatus.textContent = status;
            connectionStatus.className = `text-${color}-600`;
        }

        // Initialize broadcasting
        async function initializeBroadcasting() {
            try {
                addLog('Initializing broadcasting...', 'info');
                
                // Get configuration from server
                const configResponse = await fetch('/pusher-test/config');
                const config = await configResponse.json();
                
                // Display configuration
                configDisplay.innerHTML = `
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <strong>Broadcasting Driver:</strong> ${config.broadcast_driver}<br>
                            <strong>Pusher App ID:</strong> ${config.pusher_config.app_id || 'Not set'}<br>
                            <strong>Pusher Key:</strong> ${config.pusher_config.key || 'Not set'}<br>
                            <strong>Pusher Cluster:</strong> ${config.pusher_config.cluster || 'Not set'}
                        </div>
                        <div>
                            <strong>Host:</strong> ${config.pusher_config.host || 'Default'}<br>
                            <strong>Port:</strong> ${config.pusher_config.port || 'Default'}<br>
                            <strong>Scheme:</strong> ${config.pusher_config.scheme || 'Default'}<br>
                            <strong>BROADCAST_CONNECTION:</strong> ${config.env_vars.BROADCAST_CONNECTION || 'Not set'}
                        </div>
                    </div>
                `;

                // Initialize based on broadcast driver
                if (config.broadcast_driver === 'pusher') {
                    await initializePusher(config.pusher_config);
                } else if (config.broadcast_driver === 'reverb') {
                    await initializeReverb();
                } else {
                    addLog(`Broadcasting driver '${config.broadcast_driver}' is not supported for real-time testing`, 'warning');
                    updateConnectionStatus('Driver not supported', 'yellow');
                }
                
            } catch (error) {
                addLog(`Failed to initialize broadcasting: ${error.message}`, 'error');
                updateConnectionStatus('Initialization failed', 'red');
            }
        }

        async function initializePusher(config) {
            try {
                addLog('Initializing Pusher...', 'info');
                
                if (!config.key || !config.cluster) {
                    throw new Error('Pusher configuration incomplete');
                }

                // Initialize Pusher
                pusher = new Pusher(config.key, {
                    cluster: config.cluster,
                    encrypted: true,
                    forceTLS: true
                });

                // Initialize Echo with Pusher
                echo = new Echo({
                    broadcaster: 'pusher',
                    key: config.key,
                    cluster: config.cluster,
                    forceTLS: true,
                    encrypted: true
                });

                setupEventListeners();
                addLog('Pusher initialized successfully', 'success');
                updateConnectionStatus('Connected (Pusher)', 'green');
                
            } catch (error) {
                addLog(`Pusher initialization failed: ${error.message}`, 'error');
                updateConnectionStatus('Connection failed', 'red');
            }
        }

        async function initializeReverb() {
            try {
                addLog('Reverb is configured but requires additional setup for browser testing', 'warning');
                updateConnectionStatus('Reverb configured', 'yellow');
            } catch (error) {
                addLog(`Reverb initialization failed: ${error.message}`, 'error');
                updateConnectionStatus('Connection failed', 'red');
            }
        }

        function setupEventListeners() {
            if (!echo) return;

            // Listen for test events
            echo.channel('test-channel')
                .listen('.test-event', (data) => {
                    addLog(`Received test event: ${data.message}`, 'success');
                    addMessage(data);
                });

            // Connection state events
            if (pusher) {
                pusher.connection.bind('connected', () => {
                    addLog('Pusher connection established', 'success');
                    updateConnectionStatus('Connected', 'green');
                });

                pusher.connection.bind('disconnected', () => {
                    addLog('Pusher connection lost', 'warning');
                    updateConnectionStatus('Disconnected', 'yellow');
                });

                pusher.connection.bind('error', (error) => {
                    addLog(`Pusher connection error: ${error.message || 'Unknown error'}`, 'error');
                    updateConnectionStatus('Connection error', 'red');
                });
            }
        }

        // Event handlers
        document.getElementById('test-connection').addEventListener('click', async () => {
            try {
                addLog('Testing connection...', 'info');
                const response = await fetch('/pusher-test/connection');
                const result = await response.json();
                
                if (result.success) {
                    addLog('Connection test successful', 'success');
                    updateConnectionStatus('Test passed', 'green');
                } else {
                    addLog(`Connection test failed: ${result.message}`, 'error');
                    updateConnectionStatus('Test failed', 'red');
                }
            } catch (error) {
                addLog(`Connection test error: ${error.message}`, 'error');
                updateConnectionStatus('Test error', 'red');
            }
        });

        document.getElementById('send-notification').addEventListener('click', async () => {
            await sendNotification('Test notification from browser at ' + new Date().toLocaleTimeString());
        });

        document.getElementById('send-custom').addEventListener('click', async () => {
            const message = document.getElementById('custom-message').value.trim();
            if (message) {
                await sendNotification(message);
                document.getElementById('custom-message').value = '';
            }
        });

        document.getElementById('clear-logs').addEventListener('click', () => {
            logsEl.innerHTML = '<div class="text-gray-400">Logs cleared...</div>';
            messagesEl.innerHTML = '<div class="text-gray-500 text-sm">No messages received yet</div>';
            messageCount = 0;
            messageCountEl.textContent = '0';
        });

        async function sendNotification(message) {
            try {
                addLog(`Sending notification: ${message}`, 'info');
                
                const response = await fetch('/pusher-test/send', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({ message })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    addLog('Notification sent successfully', 'success');
                } else {
                    addLog(`Failed to send notification: ${result.message}`, 'error');
                }
            } catch (error) {
                addLog(`Send notification error: ${error.message}`, 'error');
            }
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', () => {
            addLog('Page loaded, initializing...', 'info');
            initializeBroadcasting();
        });

        // Handle custom message input
        document.getElementById('custom-message').addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                document.getElementById('send-custom').click();
            }
        });
    </script>
</body>
</html>