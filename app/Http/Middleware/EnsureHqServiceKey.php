<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureHqServiceKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = config('services.hq.service_key');
        $provided = $request->header('X-HQ-Service-Key');

        if (blank($expected) || blank($provided) || ! hash_equals($expected, $provided)) {
            return response()->json(['message' => 'Unauthorized HQ integration request.'], Response::HTTP_UNAUTHORIZED);
        }

        return $next($request);
    }
}
