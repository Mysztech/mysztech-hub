<?php

use App\Enums\PermissionEnum;
use App\Http\Controllers\api\v1\EmailController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DigitalReceiptController;
use App\Http\Controllers\FileAccessController;
<<<<<<< HEAD
use App\Http\Controllers\OnlineOrdering\OnlineOrderTrackingController;
use App\Http\Controllers\PusherTestController;
use App\Http\Controllers\QueueTestController;
=======
>>>>>>> 4b6d20c5e7a1f0fc191a5f68dfe82ebaf473ea4c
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

<<<<<<< HEAD

// to access file payment attachment
=======
// Public image serving (logos, item pictures, slideshow slides). The controller only
// hands out image files that resolve inside the storage root — see FileAccessController.
>>>>>>> 4b6d20c5e7a1f0fc191a5f68dfe82ebaf473ea4c
Route::get('/img/receipt/serve/{path}', [FileAccessController::class, 'receiptServe'])->where('path', '.*');
// Route::get('/img/receipt/serve/{fileName}', [FileAccessController::class, 'receiptServe']);
Route::get('/img/item-rep/serve/{fileName}', [FileAccessController::class, 'itemRep'])
    ->where('fileName', '.*');
Route::get('/img/slideshow/serve/{fileName}', [FileAccessController::class, 'slideShowServe']);
Route::get('/img/online-ordering/serve/{path}', [FileAccessController::class, 'onlineOrderingServe'])->where('path', '.*');

// Debug report logs: admin panel login + debug-report permission (checked in the controller,
// which redirects guests to the admin login rather than the customer one).
Route::get('/debug-report/serve/{path}', [FileAccessController::class, 'debugReportServe'])->where('path', '.*');

// Receipt / invoice PDF preview, opened from the customer panel's receipts table. Same access
// as that page (logged in + view sales report); the Receipt model's scopes then limit it to the
// user's own company and outlets, so other companies' receipts are a 404.
Route::middleware(['auth', 'can:'.PermissionEnum::ViewSalesReport()->value])->group(function () {
    Route::get('/test-receipt-pdf/{receiptId}', [EmailController::class, 'testReceiptPdf'])->name('receipts.pdf');
    Route::get('/test-invoice-pdf/{receiptId}', [EmailController::class, 'testInvoicePdf'])->name('receipts.invoice-pdf');
});

// This link is a capability URL: it is intentionally public for QR-code scanning,
// but Laravel rejects any URL whose signature has been changed or removed.
Route::get('/digital-receipts/{receipt}', [DigitalReceiptController::class, 'show'])
    ->middleware('signed')
    ->name('digital-receipts.show');

// The test/debugging tools (broadcasting, queue, email, environment) live in
// the admin panel: App\Filament\Admin\Pages\DeveloperTools, super admins only.

// Role change redirect - check session for pending redirect or go to dashboard
Route::get('/get-redirect-url', function () {
    $redirectUrl = session()->pull('pending_redirect', '/');

    return redirect($redirectUrl);
})->middleware('auth')->name('get-redirect-url');
