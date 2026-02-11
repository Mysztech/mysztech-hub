<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HandlePendingRoleRedirect
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Only process pending redirect on specific routes to avoid infinite loops
        $currentRoute = $request->route()?->getName();
        $skipRoutes = [
            'get-redirect-url', // Skip the redirect endpoint itself
            'filament.customer.auth.login',
            'filament.customer.auth.register',
            'filament.customer.auth.logout',
            'filament.customer.auth.password-reset.request',
            'filament.customer.auth.password-reset.reset',
        ];

        // Check if there's a pending redirect after role change
        if (session()->has('pending_redirect') && ! in_array($currentRoute, $skipRoutes)) {
            $redirectUrl = session()->pull('pending_redirect');

            return response()->redirectTo($redirectUrl);
        }

        return $response;
    }
}
