<?php

namespace App\Http\Middleware;

use App\Models\KitchenDisplayToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureKitchenDisplayToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();
        if (! $user || ! $token || ! in_array('kitchen-display:access', $token->abilities ?? [], true)) {
            abort(403, 'A kitchen display token is required.');
        }

        $displayToken = KitchenDisplayToken::query()
            ->where('personal_access_token_id', $token->id)
            ->whereNull('revoked_at')
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->with('display')
            ->first();
        if (! $displayToken || ! $displayToken->display?->is_enabled || $displayToken->display->pairing_status !== 'paired') {
            abort(403, 'This kitchen display token is no longer active.');
        }

        $request->attributes->set('kitchenDisplay', $displayToken->display);
        return $next($request);
    }
}
