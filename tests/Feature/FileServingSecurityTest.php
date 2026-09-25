<?php

use App\Models\User;
use Illuminate\Support\Facades\File;

// A 1x1 PNG.
const FILE_SERVING_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

const FILE_SERVING_DIR = 'zz-file-serving-test';

/**
 * Files planted for the tests. "Outside" means outside storage/app, i.e. what
 * a path traversal would have to escape to reach (the real target being .env).
 */
function plantFile(string $absolutePath, string $contents): void
{
    File::ensureDirectoryExists(dirname($absolutePath));
    file_put_contents($absolutePath, $contents);
}

function fileServingUser(bool $superAdmin, bool $canViewDebugReports = false): User
{
    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('isAdmin')->andReturn($superAdmin);
    $user->shouldReceive('isAdminPanelUser')->andReturn(true);
    // Filament Guardian's own super-admin Gate::before hook asks this.
    $user->shouldReceive('hasRole')->andReturn($superAdmin);
    // Spatie's Gate::before hook asks this for every ability; answer without touching the database.
    $user->shouldReceive('checkPermissionTo')->andReturnUsing(
        fn ($ability) => $canViewDebugReports && $ability === 'view_any_debug_report',
    );

    return $user;
}

beforeEach(function () {
    $this->png = base64_decode(FILE_SERVING_PNG);

    plantFile(storage_path('app/'.FILE_SERVING_DIR.'/logo.png'), $this->png);
    plantFile(storage_path('app/'.FILE_SERVING_DIR.'/notes.txt'), 'INTERNAL-NOTES');
    plantFile(storage_path('app/'.FILE_SERVING_DIR.'/report.pdf'), 'INTERNAL-PDF');
    plantFile(storage_path('app/'.FILE_SERVING_DIR.'-root.png'), $this->png);
    plantFile(storage_path('app/debug-reports/'.FILE_SERVING_DIR.'.txt'), 'DEBUG-LOG-CONTENT');
    plantFile(storage_path(FILE_SERVING_DIR.'-outside.png'), $this->png);
    plantFile(storage_path(FILE_SERVING_DIR.'-outside.txt'), 'OUTSIDE-SECRET');
});

afterEach(function () {
    File::deleteDirectory(storage_path('app/'.FILE_SERVING_DIR));
    @unlink(storage_path('app/'.FILE_SERVING_DIR.'-root.png'));
    @unlink(storage_path('app/debug-reports/'.FILE_SERVING_DIR.'.txt'));
    @unlink(storage_path(FILE_SERVING_DIR.'-outside.png'));
    @unlink(storage_path(FILE_SERVING_DIR.'-outside.txt'));
});

// -----------------------------------------------------------------------------
// Public image routes: still work for what they are for...
// -----------------------------------------------------------------------------

test('uploaded images are still served publicly on all three image routes', function () {
    $this->get('/img/receipt/serve/'.FILE_SERVING_DIR.'/logo.png')->assertOk();
    $this->get('/img/item-rep/serve/'.FILE_SERVING_DIR.'-root.png')->assertOk();
    $this->get('/img/slideshow/serve/'.FILE_SERVING_DIR.'-root.png')->assertOk();
});

test('image extensions are matched case-insensitively', function () {
    plantFile(storage_path('app/'.FILE_SERVING_DIR.'/UPPER.PNG'), $this->png);

    $this->get('/img/receipt/serve/'.FILE_SERVING_DIR.'/UPPER.PNG')->assertOk();
});

// -----------------------------------------------------------------------------
// ...but nothing else in storage/app is exposed
// -----------------------------------------------------------------------------

test('public routes do not serve non-image files from storage', function (string $url) {
    $this->get($url)->assertNotFound();
})->with([
    'text file' => '/img/receipt/serve/'.FILE_SERVING_DIR.'/notes.txt',
    'pdf' => '/img/receipt/serve/'.FILE_SERVING_DIR.'/report.pdf',
    'debug report log' => '/img/receipt/serve/debug-reports/'.FILE_SERVING_DIR.'.txt',
]);

test('a missing file is a plain 404 on every image route', function () {
    $this->get('/img/receipt/serve/'.FILE_SERVING_DIR.'/nope.png')->assertNotFound();
    $this->get('/img/item-rep/serve/nope.png')->assertNotFound();
    $this->get('/img/slideshow/serve/nope.png')->assertNotFound();
});

// -----------------------------------------------------------------------------
// Bucket-backed disks (Laravel Cloud swaps in an s3 disk under the disk's name)
// -----------------------------------------------------------------------------

test('the file routes serve nothing for a disk that is not local', function () {
    $bucket = [
        'driver' => 's3', 'key' => 'k', 'secret' => 's', 'bucket' => 'b',
        'region' => 'auto', 'endpoint' => 'https://example.invalid', 'throw' => false,
    ];

    config([
        'filesystems.disks.receipt' => $bucket,
        'filesystems.disks.item' => $bucket,
        'filesystems.disks.slideshow' => $bucket,
    ]);

    // The very same files that the local-disk tests above serve with a 200.
    $this->get('/img/receipt/serve/'.FILE_SERVING_DIR.'/logo.png')->assertNotFound();
    $this->get('/img/item-rep/serve/'.FILE_SERVING_DIR.'-root.png')->assertNotFound();
    $this->get('/img/slideshow/serve/'.FILE_SERVING_DIR.'-root.png')->assertNotFound();
});

test('debug reports are not served from the server when their disk is a bucket', function () {
    config(['filesystems.disks.debug_report' => [
        'driver' => 's3', 'key' => 'k', 'secret' => 's', 'bucket' => 'b',
        'region' => 'auto', 'endpoint' => 'https://example.invalid', 'throw' => false,
    ]]);

    $this->actingAs(fileServingUser(true), 'admin')
        ->get('/debug-report/serve/debug-reports/'.FILE_SERVING_DIR.'.txt')
        ->assertNotFound();
});

// -----------------------------------------------------------------------------
// Path traversal
// -----------------------------------------------------------------------------

test('path traversal cannot reach files outside the storage root', function (string $url) {
    $response = $this->get($url);

    $response->assertNotFound();
    expect($response->getContent())->not->toContain('OUTSIDE-SECRET');
})->with([
    'raw ../ (image extension)' => '/img/receipt/serve/../'.FILE_SERVING_DIR.'-outside.png',
    'encoded ..%2f (image extension)' => '/img/receipt/serve/..%2f'.FILE_SERVING_DIR.'-outside.png',
    'encoded ..%2f (any extension)' => '/img/receipt/serve/..%2f'.FILE_SERVING_DIR.'-outside.txt',
    'nested traversal' => '/img/receipt/serve/'.FILE_SERVING_DIR.'/..%2f..%2f'.FILE_SERVING_DIR.'-outside.png',
    'backslash variant' => '/img/receipt/serve/..%5c'.FILE_SERVING_DIR.'-outside.png',
]);

// -----------------------------------------------------------------------------
// Debug reports: admin only
// -----------------------------------------------------------------------------

test('guests are sent to the admin login for debug reports', function () {
    $this->get('/debug-report/serve/debug-reports/'.FILE_SERVING_DIR.'.txt')
        ->assertRedirectContains('/admin/login');
});

test('a customer-panel login does not open debug reports', function () {
    $this->actingAs(fileServingUser(true), 'web')
        ->get('/debug-report/serve/debug-reports/'.FILE_SERVING_DIR.'.txt')
        ->assertRedirectContains('/admin/login');
});

test('an admin without the debug report permission is forbidden', function () {
    $this->actingAs(fileServingUser(false), 'admin')
        ->get('/debug-report/serve/debug-reports/'.FILE_SERVING_DIR.'.txt')
        ->assertForbidden();
});

test('a super admin can open a debug report', function () {
    $response = $this->actingAs(fileServingUser(true), 'admin')
        ->get('/debug-report/serve/debug-reports/'.FILE_SERVING_DIR.'.txt');

    $response->assertOk();
    expect(file_get_contents($response->baseResponse->getFile()->getPathname()))->toBe('DEBUG-LOG-CONTENT');
});

test('an admin with the debug report permission can open a debug report', function () {
    $this->actingAs(fileServingUser(false, canViewDebugReports: true), 'admin')
        ->get('/debug-report/serve/debug-reports/'.FILE_SERVING_DIR.'.txt')
        ->assertOk();
});

test('even an authorized admin cannot use the debug report route to read other files', function (string $url) {
    $this->actingAs(fileServingUser(true), 'admin')
        ->get($url)
        ->assertNotFound();
})->with([
    'sibling folder, escaping via ..' => '/debug-report/serve/debug-reports/..%2f'.FILE_SERVING_DIR.'%2fnotes.txt',
    'file outside storage/app' => '/debug-report/serve/debug-reports/..%2f..%2f'.FILE_SERVING_DIR.'-outside.txt',
    'raw ../' => '/debug-report/serve/debug-reports/../../'.FILE_SERVING_DIR.'-outside.txt',
    'inside storage/app but not under debug-reports' => '/debug-report/serve/'.FILE_SERVING_DIR.'/notes.txt',
    'traversal from the disk root' => '/debug-report/serve/..%2f'.FILE_SERVING_DIR.'-outside.txt',
]);
