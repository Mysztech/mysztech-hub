<?php

use App\Http\Controllers\OnlineOrdering\OnlineOrderingController;
use Illuminate\Support\Facades\Route;

Route::prefix('online/v1')->middleware('throttle:online-ordering')->group(function () {
    Route::get('outlets/{slug}', [OnlineOrderingController::class, 'outlet']);
    Route::post('outlets/{slug}/quote', [OnlineOrderingController::class, 'quote']);
    Route::post('outlets/{slug}/orders', [OnlineOrderingController::class, 'store']);
});

Route::get('online/v1/orders/{publicToken}', [OnlineOrderingController::class, 'show'])
    ->where('publicToken', '[A-Za-z0-9]{48}')
    ->middleware('throttle:online-order-tracking');
