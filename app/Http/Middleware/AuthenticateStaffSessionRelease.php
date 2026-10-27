<?php

namespace App\Http\Middleware;

use App\Models\StaffSession;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateStaffSessionRelease
{
    /**
     * Authenticate a release retry as well as an active Sanctum token.
     *
     * A released staff token is expired for every normal Sanctum route, but the
     * same bearer credential may retry this idempotent endpoint to receive the
     * original success response. It cannot be used to access any other route.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $bearerToken = $request->bearerToken();
        if (! $bearerToken) {
            return $this->unauthenticated();
        }

        $accessToken = PersonalAccessToken::findToken($bearerToken);

        if (! $accessToken || ! $accessToken->tokenable) {
            return $this->unauthenticated();
        }

        $isReleasedStaffToken = StaffSession::query()
            ->where('personal_access_token_id', $accessToken->getKey())
            ->whereNotNull('released_at')
            ->exists();

        if ($accessToken->expires_at?->isPast() && ! $isReleasedStaffToken) {
            return $this->unauthenticated();
        }

        $request->setUserResolver(fn () => $accessToken->tokenable);
        $request->attributes->set('staff_session_access_token', $accessToken);

        return $next($request);
    }

    private function unauthenticated(): Response
    {
        return response()->json([
            'is_success' => false,
            'status_code' => Response::HTTP_UNAUTHORIZED,
            'message' => __('Unauthenticated.'),
            'data' => null,
            'errors' => null,
        ], Response::HTTP_UNAUTHORIZED);
    }
}
