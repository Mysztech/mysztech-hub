<?php

use App\Enums\PermissionEnum;
use App\Models\User;
use Illuminate\Support\Facades\Route;

function pdfUser(bool $canViewSalesReport): User
{
    $user = Mockery::mock(User::class)->makePartial();
    // Filament Guardian's own super-admin Gate::before hook asks this; these users are not super admins.
    $user->shouldReceive('hasRole')->andReturn(false);
    // Spatie's Gate::before hook asks this for every ability; answer without touching the database.
    $user->shouldReceive('checkPermissionTo')->andReturnUsing(
        fn ($ability) => $canViewSalesReport && $ability === PermissionEnum::ViewSalesReport()->value,
    );

    return $user;
}

test('receipt and invoice PDFs are not available to guests', function (string $url) {
    $this->get($url)->assertRedirect(route('login'));
})->with([
    'receipt' => '/test-receipt-pdf/01ARZ3NDEKTSV4RRFFQ69G5FAV',
    'invoice' => '/test-invoice-pdf/01ARZ3NDEKTSV4RRFFQ69G5FAV',
]);

test('a logged-in user without the view sales report permission is forbidden', function (string $url) {
    $this->actingAs(pdfUser(false))->get($url)->assertForbidden();
})->with([
    'receipt' => '/test-receipt-pdf/01ARZ3NDEKTSV4RRFFQ69G5FAV',
    'invoice' => '/test-invoice-pdf/01ARZ3NDEKTSV4RRFFQ69G5FAV',
]);

test('the PDF routes require the same permission as the receipts page', function (string $routeName) {
    $middleware = Route::getRoutes()->getByName($routeName)->gatherMiddleware();

    expect($middleware)
        ->toContain('auth')
        ->toContain('can:'.PermissionEnum::ViewSalesReport()->value);
})->with(['receipts.pdf', 'receipts.invoice-pdf']);
