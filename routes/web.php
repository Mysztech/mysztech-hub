<?php

use App\Http\Controllers\ContactController;
use App\Events\TestEvent;
use App\Http\Controllers\EmailTestController;
use App\Http\Controllers\EnvController;
use App\Http\Controllers\FileAccessController;
use App\Http\Controllers\PusherTestController;
use App\Http\Controllers\QueueTestController;
use App\Http\Controllers\api\v1\EmailController;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('landing.index');
})->middleware('guest');

Route::post('/contact', [ContactController::class, 'submit'])->name('contact.submit');


// to access file payment attachment
Route::get('/img/receipt/serve/{fileName}', [FileAccessController::class, 'receiptServe']);
Route::get('/img/item-rep/serve/{fileName}', [FileAccessController::class, 'itemRep']);
Route::get('/img/slideshow/serve/{fileName}', [FileAccessController::class, 'slideShowServe']);

// Test route to preview PDF design
Route::get('/test-receipt-pdf/{receiptId}', [EmailController::class, 'testReceiptPdf']);
Route::get('/test-invoice-pdf/{receiptId}', [EmailController::class, 'testInvoicePdf']);

// Environment variables display route
Route::get('/env-check', [EnvController::class, 'showEnvVariables']);

// Pusher/Broadcasting test routes
Route::get('/pusher-test', [PusherTestController::class, 'index']);
Route::get('/pusher-test/connection', [PusherTestController::class, 'testConnection']);
Route::post('/pusher-test/send', [PusherTestController::class, 'sendTestNotification']);
Route::get('/pusher-test/config', [PusherTestController::class, 'getBroadcastConfig']);

// Queue test routes
Route::get('/queue-test', [QueueTestController::class, 'index']);
Route::get('/queue-test/info', [QueueTestController::class, 'getQueueInfo']);
Route::get('/queue-test/stats', [QueueTestController::class, 'getQueueStats']);
Route::post('/queue-test/dispatch', [QueueTestController::class, 'dispatchTestJob']);
Route::get('/queue-test/result/{testId}', [QueueTestController::class, 'getTestResult']);
Route::post('/queue-test/switch-redis', [QueueTestController::class, 'switchToRedis']);
Route::post('/queue-test/clear-failed', [QueueTestController::class, 'clearFailedJobs']);

// Email test routes
Route::get('/email-test', [EmailTestController::class, 'index']);
Route::post('/email-test/send', [EmailTestController::class, 'sendTestEmail']);
Route::get('/email-test/logs', [EmailTestController::class, 'getLogs']);
Route::get('/email-test/config', [EmailTestController::class, 'getMailConfig']);
Route::post('/email-test/clear-logs', [EmailTestController::class, 'clearLogs']);
