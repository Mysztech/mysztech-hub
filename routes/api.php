<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Aggregator: load all API version route files
// require __DIR__.'/v1/api.php';
require __DIR__ . '/v2/api.php';
require __DIR__ . '/online-ordering.php';

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
