<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('shift-{shiftId}', function (User $user, $shiftId) {
    return true;
}, ['guards' => ['api']]);

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});
