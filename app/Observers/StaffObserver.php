<?php

namespace App\Observers;

use App\Models\Staff;
use App\Enums\RoleEnum;
use App\Enums\PermissionEnum;
use App\Events\StaffRoleChanged;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Symfony\Component\HttpFoundation\Response;

class StaffObserver
{
    /**
     * Handle the Staff "creating" event.
     */
    public function creating(Staff $staff): void
    {
        if (auth()->check() && !auth()->user()->isAdmin()) {
            $staff->company_id = auth()->user()->staff->company_id;
        }
    }

    /**
     * Handle the Staff "updating" event.
     * Listen for role_group_id changes for the current logged-in user.
     */
    public function updating(Staff $staff): void
    {
        // Check if role_group_id has changed
        if ($staff->isDirty('role_group_id') && Auth::check()) {
            $currentUser = Auth::user();
            // dd('updating');

            // Only process if the updated staff is the current logged-in user
            if ($currentUser->staff_id === $staff->id) {
                // Store the old and new role group IDs for later use in updated event
                $this->oldRoleGroupId = $staff->getOriginal('role_group_id');
                $this->newRoleGroupId = $staff->role_group_id;
            }
        }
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
            if ($currentUser && $currentUser->staff_id === $staff->id) {
                // Send Filament notification
                Notification::make()
                    ->title('Your role has been changed')
                    ->body('Your role has been updated to: ' . $newRoleGroup->name)
                    ->success()
                    ->sendToDatabase($currentUser);

                // Check current route and determine if redirect is needed
                $currentRoute = request()->route()?->getName();
                $allowedRoutes = $this->getAllowedRoutesForRole($newRoleGroupId);

                // If current route is not in allowed routes, redirect to the first allowed route
                if ($currentRoute && !in_array($currentRoute, $allowedRoutes)) {
                    $redirectUrl = route($allowedRoutes[0] ?? 'filament.customer.pages.sales-summary');

                    // Store redirect URL in session to be handled after response
                    session()->put('pending_redirect', $redirectUrl);
                }
            }
            // Case 2: Another user changed this staff's role
            else if ($staff->user) {
                // Send notification to the affected user
                Notification::make()
                    ->title('Your role has been changed')
                    ->body('Your role has been updated to: ' . $newRoleGroup->name)
                    ->info()
                    ->sendToDatabase($staff->user);

                // Broadcast the event to notify the user in real-time
                event(new StaffRoleChanged($staff, $newRoleGroup->name, $staff->user));

                // Also store pending redirect for this user if they're currently logged in
                if ($currentUser && $currentUser->id === $staff->user_id) {
                    $allowedRoutes = $this->getAllowedRoutesForRole($newRoleGroupId);
                    $currentRoute = request()->route()?->getName();

                    if ($currentRoute && !in_array($currentRoute, $allowedRoutes)) {
                        $redirectUrl = route($allowedRoutes[0] ?? 'filament.customer.pages.sales-summary');
                        session()->put('pending_redirect', $redirectUrl);
                    }
                }
            }
        }
    }

    /**
     * Get allowed routes for a given role group ID.
     * Dynamically determines accessible routes based on role permissions.
     * Only includes routes from the customer panel.
     */
    private function getAllowedRoutesForRole(?int $roleGroupId): array
    {
        // Always include dashboard as the default fallback
        $allowedRoutes = ['filament.customer.pages.sales-summary'];

        if (!$roleGroupId) {
            return $allowedRoutes;
        }

        // Fetch the role group with its permissions
        $roleGroup = \App\Models\RoleGroup::find($roleGroupId);

        if (!$roleGroup) {
            return $allowedRoutes;
        }

        $rolePermissions = $roleGroup->roles ?? [];

        // Map permissions to accessible routes (Customer Panel only)
        $permissionRouteMap = [
            PermissionEnum::AccessBackOffice()->value => [
                'filament.customer.resources.items.index',
                'filament.customer.resources.items.create',
                'filament.customer.resources.items.edit',
                'filament.customer.resources.customers.index',
                'filament.customer.resources.customers.create',
                'filament.customer.resources.customers.edit',
                'filament.customer.resources.payment-types.index',
                'filament.customer.resources.payment-types.create',
                'filament.customer.resources.payment-types.edit',
                'filament.customer.resources.taxes.index',
                'filament.customer.resources.taxes.create',
                'filament.customer.resources.taxes.edit',
                'filament.customer.resources.outlets.index',
                'filament.customer.resources.outlets.create',
                'filament.customer.resources.outlets.edit',
                'filament.customer.resources.staff.index',
                'filament.customer.resources.staff.create',
                'filament.customer.resources.staff.edit',
                'filament.customer.resources.role-groups.index',
                'filament.customer.resources.role-groups.create',
                'filament.customer.resources.role-groups.edit',
            ],
            PermissionEnum::ViewSalesReport()->value => [
                'filament.customer.pages.sales-summary',
                'filament.customer.pages.sales-by-category',
                'filament.customer.pages.sales-by-item',
                'filament.customer.pages.sales-by-payment-type',
                'filament.customer.pages.sales-by-staff',
                'filament.customer.pages.sales-by-tax',
                'filament.customer.pages.receipts',
            ],
            PermissionEnum::ManageItem()->value => [
                'filament.customer.resources.items.index',
                'filament.customer.resources.items.create',
                'filament.customer.resources.items.edit',
                'filament.customer.resources.categories.index',
                'filament.customer.resources.variants.index',
                'filament.customer.resources.variants.create',
                'filament.customer.resources.variants.edit',
                'filament.customer.resources.modifiers.index',
                'filament.customer.resources.modifiers.create',
                'filament.customer.resources.modifiers.edit',
            ],
            PermissionEnum::ManageEmployee()->value => [
                'filament.customer.resources.staff.index',
                'filament.customer.resources.staff.create',
                'filament.customer.resources.staff.edit',
                'filament.customer.resources.timecards.index',
            ],
            PermissionEnum::ManageCustomer()->value => [
                'filament.customer.resources.customers.index',
                'filament.customer.resources.customers.create',
                'filament.customer.resources.customers.edit',
            ],
            PermissionEnum::ManageInventory()->value => [
                'filament.customer.resources.inventory-transactions.index',
                'filament.customer.resources.inventories.index',
            ],
            PermissionEnum::AccessPOS()->value => [
                'filament.customer.pages.shifts',
                'filament.customer.resources.open-orders.index',
                'filament.customer.resources.open-orders.list',
            ],
            PermissionEnum::EditGeneralSettings()->value => [
                'filament.customer.resources.outlets.index',
                'filament.customer.resources.outlets.create',
                'filament.customer.resources.outlets.edit',
                'filament.customer.resources.pos-devices.index',
                'filament.customer.resources.receipt-settings.index',
                'filament.customer.resources.printer-settings.index',
                'filament.customer.resources.printer-settings.create',
                'filament.customer.resources.printer-settings.edit',
            ],
            PermissionEnum::ManageDepartmentPrinter()->value => [
                'filament.customer.resources.department-printers.index',
                'filament.customer.resources.department-printers.create',
                'filament.customer.resources.department-printers.edit',
                'filament.customer.resources.printer-settings.index',
                'filament.customer.resources.printer-settings.create',
                'filament.customer.resources.printer-settings.edit',
            ],
            PermissionEnum::ManageOrderOption()->value => [
                'filament.customer.resources.order-options.index',
                'filament.customer.resources.order-options.list',
                'filament.customer.resources.modifiers.index',
                'filament.customer.resources.modifiers.create',
                'filament.customer.resources.modifiers.edit',
            ],
            PermissionEnum::ManagePaymentType()->value => [
                'filament.customer.resources.payment-types.index',
                'filament.customer.resources.payment-types.create',
                'filament.customer.resources.payment-types.edit',
            ],
            PermissionEnum::ManageTax()->value => [
                'filament.customer.resources.taxes.index',
                'filament.customer.resources.taxes.create',
                'filament.customer.resources.taxes.edit',
            ],
        ];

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
        if (!empty($accessibleRoutes)) {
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
        // Uncomment below if you want to clear those references:
        $staff->shiftsOpened()->update(['opened_by' => null]);
        $staff->shiftsClosed()->update(['closed_by' => null]);
    }
}
