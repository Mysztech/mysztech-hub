<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=== Checking ItemRepresentation Structure ===\n\n";

$itemRep = App\Models\ItemRepresentation::with('item')->first();
echo "Sample ItemRepresentation ID: {$itemRep->id}\n";
echo "Has item relation: " . ($itemRep->item ? 'Yes' : 'No') . "\n\n";

echo "=== Checking Items with item_representation_id ===\n\n";
$item = App\Models\Item::whereNotNull('item_representation_id')->with('itemRepresentation', 'outlets.company')->first();

if ($item) {
    echo "Item ID: {$item->id}\n";
    echo "Item Name: {$item->name}\n";
    echo "ItemRepresentation ID: {$item->item_representation_id}\n";
    echo "Has ItemRepresentation: " . ($item->itemRepresentation ? 'Yes' : 'No') . "\n";
    
    if ($item->itemRepresentation) {
        echo "ItemRep Image Path: {$item->itemRepresentation->image_path}\n";
    }
    
    echo "Outlets Count: {$item->outlets->count()}\n";
    if ($item->outlets->count() > 0) {
        echo "First Outlet Company ID: {$item->outlets->first()->company_id}\n";
    }
}

echo "\n=== Checking orphaned ItemRepresentations ===\n\n";
$orphanedCount = App\Models\ItemRepresentation::whereDoesntHave('item')->count();
echo "Orphaned ItemRepresentations (no linked item): {$orphanedCount}\n";

$withImageCount = App\Models\ItemRepresentation::whereDoesntHave('item')->whereNotNull('image_path')->count();
echo "Orphaned with images: {$withImageCount}\n";
