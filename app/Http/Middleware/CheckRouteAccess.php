<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRouteAccess
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Only check for authenticated users in customer panel
        if (! auth()->check() || ! auth()->user()->staff) {
            return $next($request);
        }

        $currentUser = auth()->user();
        $currentRoute = $request->route()?->getName();

        // Skip checking certain routes - auth routes and basic pages
        $skipRoutes = [
            'filament.customer.auth.login',
            'filament.customer.auth.register',
            'filament.customer.auth.logout',
            'filament.customer.auth.request-password-reset',
            'filament.customer.auth.reset-password',
            'filament.customer.auth.verify-email',
            // 'filament.customer.pages.dashboard',
        ];

        if (! $currentRoute || in_array($currentRoute, $skipRoutes)) {
            return $next($request);
        }

        // Get allowed routes for the user's current role
        $allowedRoutes = $this->getAllowedRoutesForRole($currentUser->staff->role_group_id);

        // If current route is not in allowed routes, redirect to the first allowed route
        if (! in_array($currentRoute, $allowedRoutes)) {
            $redirectUrl = route($allowedRoutes[0] ?? 'filament.customer.pages.sales-summary');

            return redirect($redirectUrl);
        }

        return $next($request);
    }

    /**
     * Get allowed routes for a given role group ID.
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
}
