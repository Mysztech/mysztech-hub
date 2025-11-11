<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

echo "=== Checking Item Representations ===\n";
$itemReps = DB::table('item_representations as ir')
    ->join('items as i', 'ir.id', '=', 'i.item_representation_id')
    ->join('item_outlet as io', 'i.id', '=', 'io.item_id')
    ->join('outlets as o', 'io.outlet_id', '=', 'o.id')
    ->whereNotNull('ir.image_path')
    ->select('ir.id', 'ir.image_path', 'o.company_id')
    ->distinct()
    ->limit(5)
    ->get();

foreach ($itemReps as $ir) {
    $exists = Storage::disk('item')->exists($ir->image_path);
    echo "ID: {$ir->id}\n";
    echo "Path: {$ir->image_path}\n";
    echo "Company: {$ir->company_id}\n";
    echo "Exists: " . ($exists ? 'YES' : 'NO') . "\n";
    if ($exists) {
        echo "Full path: " . Storage::disk('item')->path($ir->image_path) . "\n";
    }
    echo "\n";
}

echo "\n=== Checking Receipt Settings ===\n";
$receipts = DB::table('receipt_settings as rs')
    ->join('outlets as o', 'rs.outlet_id', '=', 'o.id')
    ->where(function ($query) {
        $query->whereNotNull('rs.emailed_logo')
              ->orWhereNotNull('rs.printed_logo');
    })
    ->select('rs.id', 'rs.emailed_logo', 'rs.printed_logo', 'o.company_id')
    ->limit(2)
    ->get();

foreach ($receipts as $rs) {
    echo "ID: {$rs->id}\n";
    echo "Company: {$rs->company_id}\n";
    if ($rs->emailed_logo) {
        $exists = Storage::disk('receipt')->exists($rs->emailed_logo);
        echo "Emailed Logo: {$rs->emailed_logo} - " . ($exists ? 'EXISTS' : 'MISSING') . "\n";
    }
    if ($rs->printed_logo) {
        $exists = Storage::disk('receipt')->exists($rs->printed_logo);
        echo "Printed Logo: {$rs->printed_logo} - " . ($exists ? 'EXISTS' : 'MISSING') . "\n";
    }
    echo "\n";
}

echo "\n=== Storage Disk Paths ===\n";
echo "Item disk root: " . Storage::disk('item')->path('') . "\n";
echo "Receipt disk root: " . Storage::disk('receipt')->path('') . "\n";
echo "Slideshow disk root: " . Storage::disk('slideshow')->path('') . "\n";
