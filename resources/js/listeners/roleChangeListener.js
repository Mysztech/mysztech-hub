/**
 * Listen for staff role changes via broadcasting
 * This script should be included in your Filament layout or app.blade.php
 */

export function initializeRoleChangeListener() {
    console.log('Initializing role change listener');

    // Check if Filament data is available
    if (!window.filamentData || !window.filamentData.pusher) {
        console.warn('Filament broadcasting data not available. Make sure Laravel Echo is initialized.');
        return;
    }

    // Check if Echo is initialized
    if (!window.Echo) {
        console.warn('Laravel Echo not initialized. Broadcasting may not be configured.');
        return;
    }

    const echo = window.Echo;

    /**
     * Listen for role change broadcasts
     */
    function listenForRoleChanges() {
        // Get current user ID from the DOM or window object
        const userId = document.querySelector('[data-user-id]')?.dataset.userId ||
            window.currentUserId;

        if (!userId) {
            console.warn('User ID not found for broadcasting');
            return;
        }

        console.log(`Subscribing to private channel: App.Models.User.${userId}`);

        // Listen on the private channel for this user
        const subscription = echo.private(`App.Models.User.${userId}`);

        // Handle subscription errors
        subscription
            .error((error) => {
                console.error('Channel subscription error:', error);
                if (error?.status === 403) {
                    console.error('Authorization failed. Check channels.php authorization rules.');
                }
            })
            .listen('staff.role-changed', (data) => {
                console.log('✅ Role change notification received:', data);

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
            })
            // Listen for events with class-based name (Laravel default)
            .listen('.StaffRoleChanged', (data) => {
                console.log('✅ Role change received (class name):', data);
                showNotification({
                    title: 'Your role has been changed',
                    message: data.message || 'Your role has been updated',
                    type: 'info',
                });
                setTimeout(() => {
                    window.location.reload();
                }, 2000);
            })
            .on('subscribed', () => {
                console.log('✅ Successfully subscribed to private channel:', `App.Models.User.${userId}`);
            });

        // Debug: Log all events on this channel
        const originalListen = subscription.listen;
        console.log('🔍 Listening for ALL events on channel (debug)');
        subscription.listen('*', function (event, data) {
            console.log('🔍 Event received:', { event, data });
        });
    }

    /**
     * Show a notification using your app's notification system
     * Adjust this based on your actual notification implementation
     */
    function showNotification({ title, message, type = 'info' }) {
        // This will integrate with your existing notification system
        console.log(`[${type}] ${title}: ${message}`);
    }

    // Initialize listener when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', listenForRoleChanges);
    } else {
        listenForRoleChanges();
    }
}

// Auto-initialize if this script is loaded directly
if (typeof window !== 'undefined') {
    window.initializeRoleChangeListener = initializeRoleChangeListener;
    // Automatically initialize when the script loads
    initializeRoleChangeListener();
}

