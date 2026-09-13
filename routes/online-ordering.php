<?php

use App\Http\Controllers\OnlineOrdering\OnlineOrderingController;
use Illuminate\Support\Facades\Route;

Route::prefix('online/v1')->middleware('throttle:online-ordering')->group(function () {
    Route::get('outlets/{slug}', [OnlineOrderingController::class, 'outlet']);
    Route::post('outlets/{slug}/quote', [OnlineOrderingController::class, 'quote']);
    Route::post('outlets/{slug}/orders', [OnlineOrderingController::class, 'store']);
    Route::get('orders/{publicToken}', [OnlineOrderingController::class, 'show']);
});
