<?php  
  
require __DIR__.'/vendor/autoload.php';  
  
$app = require_once __DIR__.'/bootstrap/app.php';  
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();  
  
use Illuminate\Support\Facades\DB;  
use Illuminate\Support\Facades\Storage;  
  
$sample = DB::table('item_representations as ir')  
    ->join('items as i', 'ir.id', '=', 'i.item_representation_id')  
    ->join('item_outlet as io', 'i.id', '=', 'io.item_id')  
    ->join('outlets as o', 'io.outlet_id', '=', 'o.id')  
    ->whereNotNull('ir.image_path')  
    ->select('ir.id', 'ir.image_path', 'o.company_id')  
    ->distinct()  
    ->first();  
  
echo \"Sample record from database:\n\";  
echo \"  ID: {$sample-^>id}\n\";  
echo \"  Image Path in DB: {$sample-^>image_path}\n\";  
echo \"  Company ID: {$sample-^>company_id}\n\n\";  
  
$storage = Storage::disk('item');  
echo \"Storage disk 'item' root: \" . $storage->path('') . \"\n\n\";  
  
echo \"Checking if file exists:\n\";  
$possiblePaths = [  
    $sample->image_path,  
    'images/item_representation/' . $sample->image_path,  
    'images/item_representation/' . basename($sample->image_path),  
];  
  
foreach ($possiblePaths as $path) {  
    $exists = $storage->exists($path);  
    echo \"  Storage::disk('item')-^>exists('{$path}'): \" . ($exists ? 'YES' : 'NO') . \"\n\";  
} 
