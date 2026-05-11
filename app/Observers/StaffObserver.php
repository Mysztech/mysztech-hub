<?php

namespace App\Observers;

use App\Events\StaffRoleChanged;
use App\Models\Staff;
use App\Services\DataChangeEventService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;

class StaffObserver
{
    /**
     * Handle the Staff "creating" event.
     */
    public function creating(Staff $staff): void
    {
        if (auth()->check() && ! auth()->user()->isAdmin() && $staff->company_id === null) {
             $staff->company_id = auth()->user()->staff->company_id;
        }
    }

    /**
     * Handle the Staff "updating" event.
     * Listen for role_group_id changes for the current logged-in user.
     */
    public function updating(Staff $staff): void
    {
        //
    }

    /**
     * Handle the Staff "updated" event.
     * Redirect user if role changed and send notification.
     * Also broadcast to other users if their role was changed by someone else.
     */
    public function updated(Staff $staff): void
    {
        if ($staff->wasChanged('role_group_id')) {
            $newRoleGroup = $staff->roleGroup;
            $newRoleGroupId = $staff->role_group_id;
            $currentUser = Auth::user();

            // Case 1: User changed their own role
            if ($currentUser && $currentUser->staff->id === $staff->id) {
                // Send Filament notification
                Notification::make()
                    ->title('Your role has been changed')
                    ->body('Your role has been updated to: ' . $newRoleGroup->name)
                    ->success()
                    ->sendToDatabase($currentUser);

                // Don't set pending_redirect for Case 1 - let CheckRouteAccess middleware handle it
                // The middleware will automatically redirect if current route is not accessible
            }
            // Case 2: Another user changed this staff's role
            elseif ($staff->user) {
                // Send notification to the affected user
                Notification::make()
                    ->title('Your role has been changed')
                    ->body('Your role has been updated to: ' . $newRoleGroup->name)
                    ->info()
                    ->sendToDatabase($staff->user);

                // Get allowed routes for the affected user's new role
                $allowedRoutes = $this->getAllowedRoutesForRole($newRoleGroupId);
                $redirectUrl = route($allowedRoutes[0] ?? 'filament.customer.pages.sales-summary');

                // Broadcast the event to notify the user in real-time with redirect URL and allowed routes
                event(new StaffRoleChanged($staff, $newRoleGroup->name, $staff->user, $redirectUrl, $allowedRoutes));

                // Also store pending redirect for this user if they're currently logged in
                if ($currentUser && $currentUser->id === $staff->user_id) {
                    session()->put('pending_redirect', $redirectUrl);
                }
            }
        }
    }

    /**
     * Get allowed routes for a given role group ID.
     * Dynamically determines accessible routes based on role permissions.
     * Only includes routes from the customer panel.
     */
    private function getAllowedRoutesForRole(?string $roleGroupId): array
    {
        $allowedRoutes = [];

        if (! $roleGroupId) {
            return $allowedRoutes;
        }

        // Fetch the role group with its permissions
        $roleGroup = \App\Models\RoleGroup::find($roleGroupId);

        if (! $roleGroup) {
            return $allowedRoutes;
        }

        $rolePermissions = $roleGroup->roles ?? [];
        $permissionRouteMap = config('permission-routes.permission_routes', []);

        // Sort permissions so AccessBackOffice is processed last
        // this is to avoid from being redirected to dashboard prematurely
        usort($rolePermissions, function ($a, $b) {
            $accessBackOfficeValue = \App\Enums\PermissionEnum::AccessBackOffice()->value;
            if ($a === $accessBackOfficeValue) {
                return 1;
            }
            if ($b === $accessBackOfficeValue) {
                return -1;
            }

            return 0;
        });

        // Collect all accessible routes based on permissions
        $accessibleRoutes = [];
        foreach ($rolePermissions as $permission) {
            if (isset($permissionRouteMap[$permission])) {
                $accessibleRoutes = array_merge($accessibleRoutes, $permissionRouteMap[$permission]);
            }
        }

        // Remove duplicates and add dashboard as fallback
        $accessibleRoutes = array_unique($accessibleRoutes);
        $accessibleRoutes = array_values($accessibleRoutes); // Re-index array

        // If there are accessible routes, use them; otherwise use dashboard
        if (! empty($accessibleRoutes)) {
            return $accessibleRoutes;
        }

        return $allowedRoutes;
    }

    // /**
    //  * Handle the Staff "deleting" event.
    //  * Delete all related relationships before the staff record is deleted.
    //  */
    public function deleting(Staff $staff): void
    {
        // Detach outlets relationship
        $staff->outlets()->detach();

        // Note: For shifts where staff is opened_by or closed_by,
        // consider setting those fields to null instead of deleting shifts
        $staff->shiftsOpened()->update(['opened_by' => null]);
        $staff->shiftsClosed()->update(['closed_by' => null]);

        // Dispatch the User deleted event to Pusher BEFORE the staff is deleted
        // This ensures POS devices are notified and we still have access to the user data
        if ($staff->user) {
            app(DataChangeEventService::class)->dispatchDataChangeEvent($staff->user, 'deleted');
        }
    }

    /**
     * Handle the Staff "deleted" event.
     * Delete the associated User after the staff record is deleted.
     */
    public function deleted(Staff $staff): void
    {
        // Now that Staff is deleted, we can safely delete the User without FK constraint issues
        // We need to find the user by ID since the relationship is no longer accessible
        if ($staff->user_id) {
            $user = \App\Models\User::find($staff->user_id);
            if ($user) {
                $user->delete();
            }
        }
    }
}
