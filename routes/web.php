<?php

use App\Http\Controllers\api\v1\EmailController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DigitalReceiptController;
use App\Http\Controllers\EmailTestController;
use App\Http\Controllers\EnvController;
use App\Http\Controllers\FileAccessController;
use App\Http\Controllers\OnlineOrdering\OnlineOrderTrackingController;
use App\Http\Controllers\PusherTestController;
use App\Http\Controllers\QueueTestController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('landing.index');
})->middleware('guest');

Route::get('/privacy-policy', function () {
    return view('landing.privacy-policy');
})->name('privacy-policy');

Route::redirect('laravel/login', '/login')->name('login');

Route::get('/track-order/{publicToken}', [OnlineOrderTrackingController::class, 'show'])
    ->where('publicToken', '[A-Za-z0-9]{48}')
    ->middleware('throttle:online-order-tracking')
    ->name('online-orders.track');

Route::post('/contact', [ContactController::class, 'submit'])->name('contact.submit');


// to access file payment attachment
Route::get('/img/receipt/serve/{path}', [FileAccessController::class, 'receiptServe'])->where('path', '.*');
// Route::get('/img/receipt/serve/{fileName}', [FileAccessController::class, 'receiptServe']);
Route::get('/img/item-rep/serve/{fileName}', [FileAccessController::class, 'itemRep'])
    ->where('fileName', '.*');
Route::get('/img/slideshow/serve/{fileName}', [FileAccessController::class, 'slideShowServe']);
Route::get('/img/online-ordering/serve/{path}', [FileAccessController::class, 'onlineOrderingServe'])->where('path', '.*');

// Debug report file serving
Route::get('/debug-report/serve/{path}', [FileAccessController::class, 'debugReportServe'])->where('path', '.*');

// Test route to preview PDF design
Route::get('/test-receipt-pdf/{receiptId}', [EmailController::class, 'testReceiptPdf']);
Route::get('/test-invoice-pdf/{receiptId}', [EmailController::class, 'testInvoicePdf']);

// This link is a capability URL: it is intentionally public for QR-code scanning,
// but Laravel rejects any URL whose signature has been changed or removed.
Route::get('/digital-receipts/{receipt}', [DigitalReceiptController::class, 'show'])
    ->middleware('signed')
    ->name('digital-receipts.show');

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

// Role change redirect - check session for pending redirect or go to dashboard
Route::get('/get-redirect-url', function () {
    $redirectUrl = session()->pull('pending_redirect', '/');

    return redirect($redirectUrl);
})->middleware('auth')->name('get-redirect-url');

// Email test routes
Route::get('/email-test', [EmailTestController::class, 'index']);
Route::post('/email-test/send', [EmailTestController::class, 'sendTestEmail']);
Route::get('/email-test/logs', [EmailTestController::class, 'getLogs']);
Route::get('/email-test/config', [EmailTestController::class, 'getMailConfig']);
Route::post('/email-test/clear-logs', [EmailTestController::class, 'clearLogs']);
