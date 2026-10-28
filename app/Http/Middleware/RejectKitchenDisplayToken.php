<?php

namespace App\Http\Middleware;

use App\Models\KitchenDisplayToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Prevent a display-scoped credential from being used against ordinary POS APIs. */
class RejectKitchenDisplayToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->user()?->currentAccessToken();
        if ($token && in_array('kitchen-display:access', $token->abilities ?? [], true)
            && KitchenDisplayToken::query()->where('personal_access_token_id', $token->id)->exists()) {
            abort(403, 'Kitchen display tokens may only access kitchen ticket APIs.');
        }

        return $next($request);
    }
}
