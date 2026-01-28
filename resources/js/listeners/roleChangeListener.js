/**
 * Listen for staff role changes via broadcasting
 * This script should be included in your Filament layout or app.blade.php
 * CommonJS version for production compatibility
 */

(function () {
    'use strict';

    /**
     * Initialize Laravel Echo for broadcasting
     */
    function initializeEcho() {
        if (window.Echo) {
            console.log('Echo already initialized');
            return;
        }

        console.log('Initializing Laravel Echo');

        // Make sure pusher-js is available
        if (typeof Pusher === 'undefined') {
            console.warn('Pusher not loaded. Make sure pusher-js is included in your layout.');
            return;
        }

        // Initialize Echo
        window.Echo = new window.Echo({
            broadcaster: 'pusher',
            key: document.querySelector('meta[name="pusher-app-key"]')?.content ||
                window.VITE_PUSHER_APP_KEY ||
                'your-pusher-key',
            cluster: document.querySelector('meta[name="pusher-app-cluster"]')?.content ||
                window.VITE_PUSHER_APP_CLUSTER ||
                'mt1',
            forceTLS: true,
            enableLogging: true,
        });

        console.log('Laravel Echo initialized successfully');
    }

    /**
     * Show a notification using your app's notification system
     * Adjust this based on your actual notification implementation
     */
    function showNotification({ title, message, type = 'info' }) {
        // This will integrate with your existing notification system
        console.log(`[${type}] ${title}: ${message}`);
    }

    /**
     * Set up the role change listener on the private channel
     */
    function listenForRoleChanges() {
        console.log('Listening for role change events');

        // Get current user ID from the DOM or window object
        const userId = document.querySelector('[data-user-id]')?.dataset.userId ||
            window.currentUserId;

        if (!userId) {
            console.warn('User ID not found for broadcasting');
            return;
        }

        console.log('Setting up private channel for user:', userId);

        // Listen on the private channel for this user
        window.Echo.private(`user.${userId}`)
            .listen('staff.role-changed', (data) => {
                console.log('Role change notification received:', data);

                // Show browser notification if available
                if ('Notification' in window && Notification.permission === 'granted') {
                    new Notification('Role Changed', {
                        body: data.message,
                        icon: '/images/notification-icon.png',
                    });
                }

                // Show toast notification using your app's notification system
                showNotification({
                    title: 'Your role has been changed',
                    message: data.message,
                    type: 'info',
                });

                // Redirect after a short delay to allow notification to be seen
                setTimeout(() => {
                    window.location.reload();
                }, 2000);
            });
    }

    // Wait for Echo to be available globally (from Laravel Echo package)
    function initializeRoleChangeListener() {
        console.log('Initializing role change listener');

        // Initialize Echo first
        initializeEcho();

        // Retry logic - wait up to 2 seconds for Echo to load
        let attempts = 0;
        const maxAttempts = 20;

        const checkEcho = setInterval(() => {
            attempts++;

            if (window.Echo) {
                clearInterval(checkEcho);
                console.log('Echo found, setting up listeners');
                listenForRoleChanges();
                return;
            }

            if (attempts >= maxAttempts) {
                clearInterval(checkEcho);
                console.warn('Laravel Echo not loaded after 2 seconds. Broadcasting may not work. Make sure laravel-echo and pusher-js are loaded.');
                return;
            }
        }, 100);
    }

    // Initialize when document is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeRoleChangeListener);
    } else {
        initializeRoleChangeListener();
    }

    // Expose to window for manual initialization if needed
    window.initializeRoleChangeListener = initializeRoleChangeListener;
})();

