<?php

namespace App\Http\Controllers;

use App\Models\DebugReport;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves uploaded files.
 *
 * Every disk used here (receipt, slideshow, item, debug_report) is rooted at
 * the whole storage/app directory, so the requested path must never be trusted
 * to stay inside a folder or to point at something safe to publish. See
 * resolveFile() for how that is enforced.
 */
class FileAccessController extends Controller
{
    /**
     * The only kinds of file the public routes hand out: uploaded images
     * (logos, item pictures, slideshow slides). Anything else in storage/app —
     * logs, generated PDFs, exports — is not for the public.
     */
    private const PUBLIC_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    public function receiptServe($path)
    {
        return response()->file($this->resolveFile('receipt', $path, extensions: self::PUBLIC_EXTENSIONS));
    }

    public function slideshowServe($fileName)
    {
        return response()->file($this->resolveFile('slideshow', $fileName, extensions: self::PUBLIC_EXTENSIONS));
    }

    public function itemRep($fileName)
    {
        return response()->file($this->resolveFile('item', $fileName, extensions: self::PUBLIC_EXTENSIONS));
    }

<<<<<<< HEAD
    public function onlineOrderingServe($path)
    {
        $filepath = Storage::disk("online_ordering")->path($path);

        if (!file_exists($filepath)) {
            abort(404);
        }

        return response()->file($filepath);
    }

    public function debugReportServe($path)
=======
    /**
     * Debug report logs come from devices and can contain sensitive data, so
     * unlike the image routes this one needs an admin-panel login with the
     * same permission as viewing debug reports in the panel.
     */
    public function debugReportServe($path): BinaryFileResponse|RedirectResponse
>>>>>>> 4b6d20c5e7a1f0fc191a5f68dfe82ebaf473ea4c
    {
        // Same guard the admin panel uses, so permission checks resolve identically.
        Auth::shouldUse('admin');

        $user = Auth::guard('admin')->user();

        if (! $user) {
            return redirect()->guest(Filament::getPanel('admin')->getLoginUrl());
        }

        abort_unless(Gate::forUser($user)->allows('viewAny', DebugReport::class), 403);

        return response()->file($this->resolveFile('debug_report', $path, directory: 'debug-reports'));
    }

    /**
     * Absolute path of a file that is safe to serve, or a 404.
     *
     * $path is relative to the disk root, exactly like the paths stored in the
     * database and produced by the disk's url(). It is resolved on disk
     * (following ".." and symlinks) and must end up inside the disk root — or
     * inside $directory of it — so encoded traversal such as "..%2f..%2f.env"
     * cannot escape. A file the caller isn't allowed to see is answered
     * exactly like a missing one.
     *
     * @param  string|null  $directory  folder (relative to the disk root) the file must be inside
     * @param  array<int, string>|null  $extensions  allowed extensions, lowercase; null allows any
     */
    private function resolveFile(string $disk, string $path, ?string $directory = null, ?array $extensions = null): string
    {
        // These routes stream files from this server's own filesystem. A disk that is
        // not local — e.g. a Laravel Cloud bucket, which Cloud swaps in under the disk's
        // name — has no path to resolve here (path() would just echo the key back and
        // realpath() would then look relative to the working directory), and its files
        // are served from the bucket's own URL instead.
        if (config("filesystems.disks.{$disk}.driver") !== 'local') {
            abort(404);
        }

        $storage = Storage::disk($disk);

        $base = realpath($storage->path($directory ?? ''));
        $file = realpath($storage->path(ltrim($path, '/')));

        if ($base === false
            || $file === false
            || ! is_file($file)
            || ! str_starts_with($file, rtrim($base, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)) {
            abort(404);
        }

        if ($extensions !== null && ! in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), $extensions, true)) {
            abort(404);
        }

        return $file;
    }
}
