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

        // Check if there's a pending redirect after role change
        if (session()->has('pending_redirect')) {
            $redirectUrl = session()->pull('pending_redirect');

            return response()->redirectTo($redirectUrl);
        }

        return $response;
    }
}
