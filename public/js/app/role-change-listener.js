/**
 * Listen for staff role changes via broadcasting
 * This script should be included in your Filament layout or app.blade.php
 * CommonJS version for production compatibility
 */

(function () {
    'use strict';

    // Wait for Echo to be available globally (from Laravel Echo package)
    function initializeRoleChangeListener() {
        console.log('Initializing role change listener');

        // Check if Echo is available
        if (typeof window.Echo === 'undefined') {
            console.warn('Laravel Echo not loaded. Make sure laravel-echo is included.');
            return;
        }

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

    // Initialize when document is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeRoleChangeListener);
    } else {
        initializeRoleChangeListener();
    }

    // Expose to window for manual initialization if needed
    window.initializeRoleChangeListener = initializeRoleChangeListener;
})();

