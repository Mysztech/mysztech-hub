# Staff Role Change Broadcasting Setup

## Overview
This system enables real-time notifications and redirects when a staff member's role is changed, whether by themselves or by another user. It uses Laravel Broadcasting with Pusher, Reverb, or another WebSocket provider.

## Components

### 1. **Event: StaffRoleChanged** (`app/Events/StaffRoleChanged.php`)
- Broadcasts when a staff member's role is changed
- Sends to a private channel for the affected user
- Includes role name and message in broadcast data

### 2. **Observer: StaffObserver** (`app/Observers/StaffObserver.php`)
The observer handles two scenarios:

#### Case 1: User Changes Their Own Role
- Sends Filament database notification
- Checks if current route is allowed for new role
- Redirects to first allowed route if needed
- Uses session to store redirect URL

#### Case 2: Another User Changes This Staff's Role
- Sends Filament database notification to affected user
- Broadcasts `StaffRoleChanged` event to notify user in real-time
- If affected user is currently logged in, redirects them immediately
- Otherwise, they'll receive broadcast and see notification

### 3. **Middleware: HandlePendingRoleRedirect** (`app/Http/Middleware/HandlePendingRoleRedirect.php`)
- Intercepts responses after role change
- Checks for pending redirect in session
- Performs redirect to allowed route

### 4. **Broadcast Routes** (`routes/channels.php`)
Defines the `user.{userId}` private channel that ensures only the specific user can receive notifications.

## Setup Instructions

### Step 1: Configure Broadcasting Connection
Update your `.env` file:

```env
BROADCAST_CONNECTION=pusher  # or 'reverb' for Laravel Reverb

# For Pusher
PUSHER_APP_ID=your_app_id
PUSHER_APP_KEY=your_app_key
PUSHER_APP_SECRET=your_app_secret
PUSHER_APP_CLUSTER=mt1

# For Laravel Reverb
REVERB_APP_ID=your_app_id
REVERB_APP_KEY=your_app_key
REVERB_APP_SECRET=your_app_secret
```

### Step 2: Include JavaScript Listener
Add the role change listener to your Filament layout or app template:

```blade
<!-- In your main layout (e.g., app.blade.php or Filament layout) -->
@vite(['resources/js/listeners/roleChangeListener.js'])

<!-- Add user ID to the page for broadcasting (in body tag or data attribute) -->
<div data-user-id="{{ auth()->id() }}"></div>
```

### Step 3: Install Broadcasting Dependencies

```bash
npm install --save-dev laravel-echo pusher-js
# or for Reverb
npm install --save-dev laravel-echo
```

### Step 4: Import Echo in Your JavaScript

```javascript
// resources/js/app.js
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: 'pusher',
    key: import.meta.env.VITE_PUSHER_APP_KEY,
    cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER,
    encrypted: true,
});
```

## How It Works

### Scenario 1: User Changes Own Role
1. User updates their role in Filament
2. Observer detects change in `updated()` event
3. Database notification sent
4. If current route not allowed, redirect URL stored in session
5. Middleware intercepts response and performs redirect
6. User sees notification and is redirected to allowed page

### Scenario 2: Admin Changes Another User's Role
1. Admin updates employee's role
2. Observer detects change and that it's not the current user
3. Broadcasts `StaffRoleChanged` event to employee's private channel
4. Employee receives real-time notification via WebSocket
5. If employee is logged in, they're also redirected via session
6. If offline, they'll see notification when they next log in

## Browser Notifications

The JavaScript listener can show browser notifications if permission is granted:

```javascript
// Request notification permission on first visit
Notification.requestPermission();
```

## Testing

To test role changes in development:

```bash
# Open two browser windows/tabs
# Log in as an admin in one, and as an employee in another

# In admin tab:
# 1. Go to Staff management
# 2. Edit the employee
# 3. Change their role
# 4. Save

# In employee tab:
# You should see:
# 1. Real-time notification (if page is active)
# 2. Browser notification (if enabled)
# 3. Automatic redirect if current page is restricted
# 4. Database notification in notification center
```

## Customization

### Add More Permissions to Routes Map
Edit `StaffObserver::getAllowedRoutesForRole()` to add more permissions and their corresponding routes.

### Customize Notification
Modify the notification in `StaffObserver::updated()`:

```php
Notification::make()
    ->title('Custom Title')
    ->body('Custom message')
    ->icon('heroicon-o-information-circle')
    ->info()
    ->sendToDatabase($user);
```

### Change Redirect Behavior
Modify the redirect logic in `StaffObserver::updated()` or the middleware.

## Troubleshooting

### Notifications Not Working
- Verify `BROADCAST_CONNECTION` is set in `.env`
- Check Pusher/Reverb credentials are correct
- Ensure JavaScript listener is imported in layout
- Check browser console for errors

### Redirects Not Happening
- Verify middleware is registered in `bootstrap/app.php`
- Check if routes exist in `php artisan route:list`
- Ensure session is configured correctly

### Real-time Notifications Not Appearing
- Check WebSocket connection in browser DevTools (Network tab)
- Verify user ID is correctly set in HTML
- Check private channel authorization in `routes/channels.php`

## Security Notes

- Private channels ensure only the intended user receives notifications
- Channel authorization checked by `routes/channels.php`
- Broadcasting requires authentication to work properly
- No sensitive data is transmitted in broadcasts
