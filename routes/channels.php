<?php

use App\Models\Company;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Log;

Broadcast::channel('shift-{shiftId}', function (User $user, $shiftId) {
    return true;
}, ['guards' => ['api']]);
/**
 * Private channel for user-specific notifications (role changes, etc.)
 */
Broadcast::private('user.{userId}', function (User $user, $userId) {
    return (int) $user->id === (int) $userId;
});

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});
