<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckCompanyBanned
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip logout route so banned users can still log out
        if ($request->routeIs('*.auth.logout') || $request->routeIs('logout')) {
            return $next($request);
        }

        // Only check for authenticated users with staff relationship
        if (! auth()->check() || ! auth()->user()->staff) {
            return $next($request);
        }

        $company = auth()->user()->staff->company;

        // Check if company is banned
        if ($company?->accessControl?->is_banned) {
            // auth()->logout();

            // $request->session()->invalidate();
            // $request->session()->regenerateToken();

            abort(Response::HTTP_FORBIDDEN, __('auth.company_banned'));
        }

        // Check if access control is active and expired
        $accessControl = $company?->accessControl;
        if ($accessControl?->is_active && $accessControl?->end_date?->isPast()) {
            abort(Response::HTTP_FORBIDDEN, __('auth.access_expired'));
        }

        return $next($request);
    }
}
