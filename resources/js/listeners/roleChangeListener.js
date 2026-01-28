/**
 * Listen for staff role changes via broadcasting
 * This script should be included in your Filament layout or app.blade.php
 */

import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

// Initialize Echo with Pusher (or your preferred broadcaster)
window.Pusher = Pusher;

export function initializeRoleChangeListener() {
    console.log('Initializing role change listener');
    // Only initialize if broadcasting is configured
    if (!import.meta.env.VITE_PUSHER_APP_KEY) {
        console.warn('Broadcasting not configured. Set VITE_PUSHER_APP_KEY in .env');
        return;
    }

    const echo = new Echo({
        broadcaster: 'pusher',
        key: import.meta.env.VITE_PUSHER_APP_KEY,
        cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER,
        encrypted: true,
    });

    /**
     * Listen for role change broadcasts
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

        // Listen on the private channel for this user
        echo.private(`user.${userId}`)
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
}
