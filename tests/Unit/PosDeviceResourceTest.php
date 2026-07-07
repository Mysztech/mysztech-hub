<?php

use App\Http\Resources\v1\PosDeviceResource;
use App\Models\PosDevice;

test('it includes is_main_device in the api resource payload', function () {
    $device = new PosDevice([
        'id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV',
        'outlet_id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV',
        'name' => 'Main Device',
        'code' => '001',
        'next_rn_receipt' => 1,
        'is_active' => true,
        'is_main_device' => true,
    ]);

    $payload = (new PosDeviceResource($device))->resolve();

    expect($payload['is_main_device'])->toBeTrue();
});
