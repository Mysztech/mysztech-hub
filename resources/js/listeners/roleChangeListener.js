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
            .on('subscribed', () => {
                console.log('✅ Successfully subscribed to private channel:', `App.Models.User.${userId}`);
            });

        // Handle messages from Pusher directly
        if (echo.connector?.pusher) {
            echo.connector.pusher.connection.bind('message', function (data) {
                // If this is a staff role change event for our channel, handle it
                if (data.event === 'staff.role-changed' && data.channel === `private-App.Models.User.${userId}`) {
                    console.log('✅ Role change event received');
                    handleRoleChange(data.data);
                }
            });
        }
    }

    /**
     * Handle role change event
     */
    function handleRoleChange(data) {
        try {
            console.log('Role change triggered:', data);

            // Get current route from the URL or DOM
            const currentRoute = getCurrentRoute();
            const allowedRoutes = data.allowed_routes || [];

            console.log('Current route:', currentRoute);
            console.log('Allowed routes:', allowedRoutes);

            // Check if current route is already allowed in the new role
            if (currentRoute && allowedRoutes.includes(currentRoute)) {
                console.log('✅ Current route is still allowed. No redirect needed.');

                // Show notification
                showNotification({
                    title: 'Your role has been changed',
                    message: data.message,
                    type: 'info',
                });

                // Silently refresh all Livewire components to update UI with new permissions
                if (window.Livewire) {
                    console.log('🔄 Refreshing Livewire components...');
                    try {
                        // Get all Livewire components and refresh them
                        const components = window.Livewire.all();
                        Object.values(components).forEach(component => {
                            component.$refresh();
                        });
                        console.log('✅ Components refreshed');
                    } catch (error) {
                        console.warn('Could not refresh components:', error);
                    }
                } else {
                    console.warn('Livewire not available. UI may not update.');
                }

                return;
            }

            // Show browser notification if available
            if ('Notification' in window && Notification.permission === 'granted') {
                new Notification('Role Changed', {
                    body: data.message,
                    icon: '/images/notification-icon.png',
                });
            }

            // Show toast notification
            showNotification({
                title: 'Your role has been changed',
                message: data.message,
                type: 'info',
            });

            // Use the redirect URL from the event if available, otherwise use get-redirect-url endpoint
            const redirectUrl = data.redirect_url || '/get-redirect-url';

            setTimeout(() => {
                window.location.href = redirectUrl;
            }, 2000);
        } catch (error) {
            console.error('Error handling role change:', error);
        }
    }

    /**
     * Get current route name from the DOM or URL
     */
    function getCurrentRoute() {
        // Try to get route from data attribute first (if Filament provides it)
        const routeElement = document.querySelector('[data-route-name]');
        if (routeElement) {
            return routeElement.dataset.routeName;
        }

        // Try to get from window object (if set by your app)
        if (window.currentRoute) {
            return window.currentRoute;
        }

        // If not available, return null - we can't determine current route
        return null;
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

