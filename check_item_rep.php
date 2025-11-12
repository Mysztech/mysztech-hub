<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$itemRepId = $argv[1] ?? '01jwkt7j9bmz5ne4rm4450enrp';

$itemRep = App\Models\ItemRepresentation::with('item.outlets.company')->find($itemRepId);

if (!$itemRep) {
    echo "ItemRepresentation not found\n";
    exit(1);
}

echo "ItemRep ID: {$itemRep->id}\n";
echo "Image Path: {$itemRep->image_path}\n";
echo "Has Item: " . ($itemRep->item ? 'Yes' : 'No') . "\n";

if ($itemRep->item) {
    echo "Item ID: {$itemRep->item->id}\n";
    echo "Item Name: {$itemRep->item->name}\n";
    echo "Outlets Count: {$itemRep->item->outlets->count()}\n";
    
    if ($itemRep->item->outlets->count() > 0) {
        $outlet = $itemRep->item->outlets->first();
        echo "First Outlet ID: {$outlet->id}\n";
        echo "First Outlet Name: {$outlet->name}\n";
        echo "Company ID: {$outlet->company_id}\n";
    } else {
        echo "No outlets attached to this item\n";
    }
} else {
    echo "No item linked to this ItemRepresentation\n";
}
