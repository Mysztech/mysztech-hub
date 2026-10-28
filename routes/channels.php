<?php

use App\Models\User;
use App\Models\KitchenDisplayToken;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('shift-{shiftId}', function (User $user, $shiftId) {
    return true;
}, ['guards' => ['api']]);

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('kitchen-display-{displayId}', function (User $user, string $displayId) {
    $token = $user->currentAccessToken();
    if (! $token || ! in_array('kitchen-display:access', $token->abilities ?? [], true)) {
        return false;
    }

    return KitchenDisplayToken::query()
        ->where('kitchen_display_id', $displayId)
        ->where('personal_access_token_id', $token->id)
        ->whereNull('revoked_at')
        ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
        ->exists();
}, ['guards' => ['api']]);

Broadcast::channel('outlet-{outletId}', function (User $user, string $outletId) {
    // A display credential is deliberately limited to its own display channel.
    $token = $user->currentAccessToken();
    if ($token && in_array('kitchen-display:access', $token->abilities ?? [], true)
        && KitchenDisplayToken::query()->where('personal_access_token_id', $token->id)->exists()) {
        return false;
    }
    return $user->staff()->withoutGlobalScopes()->first()?->outlets()->whereKey($outletId)->exists() ?? false;
}, ['guards' => ['api']]);
