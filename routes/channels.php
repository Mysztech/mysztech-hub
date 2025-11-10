<?php

use App\Models\Company;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Log;

Broadcast::channel('shift-{shiftId}', function (User $user, $shiftId) {
    return true;
}, ['guards' => ['api']]);
