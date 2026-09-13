<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FileAccessController extends Controller
{
    public function receiptServe($path)
    {
        $filepath = Storage::disk("receipt")->path($path);

        if (!file_exists($filepath)) {
            abort(404);
        }

        return response()->file($filepath);
    }
    /* public function receiptServe($fileName)
    {
        $filepath = Storage::disk("receipt")->path($fileName);
        return response()->file($filepath);
    } */

    public function slideshowServe($fileName)
    {
        $filepath = Storage::disk("slideshow")->path($fileName);
        return response()->file($filepath);
    }

    public function itemRep($fileName)
    {
        $filepath = Storage::disk("item")->path($fileName);
        return response()->file($filepath);
    }

    public function onlineOrderingServe($path)
    {
        $filepath = Storage::disk("online_ordering")->path($path);

        if (!file_exists($filepath)) {
            abort(404);
        }

        return response()->file($filepath);
    }

    public function debugReportServe($path)
    {
        $filepath = Storage::disk("debug_report")->path($path);

        if (!file_exists($filepath)) {
            abort(404);
        }

        return response()->file($filepath);
    }
}
