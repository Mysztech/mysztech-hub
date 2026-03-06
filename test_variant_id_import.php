<?php

/**
 * Test script to verify variant IDs are created during import
 * Run this script: php test_variant_id_import.php
 */

require __DIR__ . '/vendor/autoload.php';

use App\Filament\Imports\ItemImporter;
use App\Models\Item;
use Illuminate\Support\Facades\DB;

// Bootstrap Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "==========================================================\n";
echo "Testing Variant ID Creation in ItemImporter\n";
echo "==========================================================\n\n";

// Test data - Sample import rows with variants
$testRows = [
    [
        'item_name' => 'Test Coffee',
        'category' => 'Beverages',
        'description' => 'Test coffee item',
        'selling_price' => '',
        'cost_price' => '',
        'sku' => 'TEST-COFFEE-001',
        'barcode' => '123456789',
        'variant_name' => 'Small',
        'variant_price' => 5.00,
        'variant_cost' => 2.50,
        'variant_sku' => 'TEST-COFFEE-S',
        'variant_barcode' => '123456789001',
        'sold_by' => 1,
        'tracking_enabled' => true,
        'outlets' => 'All Outlets',
        'taxes' => '',
        'modifiers' => '',
    ],
    [
        'item_name' => '',  // Inherits from previous row
        'category' => '',
        'description' => '',
        'selling_price' => '',
        'cost_price' => '',
        'sku' => '',
        'barcode' => '',
        'variant_name' => 'Medium',
        'variant_price' => 7.00,
        'variant_cost' => 3.50,
        'variant_sku' => 'TEST-COFFEE-M',
        'variant_barcode' => '123456789002',
        'sold_by' => '',
        'tracking_enabled' => '',
        'outlets' => '',
        'taxes' => '',
        'modifiers' => '',
    ],
    [
        'item_name' => '',  // Inherits from previous row
        'category' => '',
        'description' => '',
        'selling_price' => '',
        'cost_price' => '',
        'sku' => '',
        'barcode' => '',
        'variant_name' => 'Large',
        'variant_price' => 9.00,
        'variant_cost' => 4.50,
        'variant_sku' => 'TEST-COFFEE-L',
        'variant_barcode' => '123456789003',
        'sold_by' => '',
        'tracking_enabled' => '',
        'outlets' => '',
        'taxes' => '',
        'modifiers' => '',
    ],
];

echo "Step 1: Preparing test data...\n";
echo "  - Item: Test Coffee\n";
echo "  - Variants: Small, Medium, Large\n\n";

// Clean up any existing test item
try {
    $existingItem = Item::where('sku', 'TEST-COFFEE-001')->first();
    if ($existingItem) {
        echo "Cleaning up existing test item...\n";
        $existingItem->delete();
    }
} catch (\Exception $e) {
    echo "Warning: Could not clean up existing item: " . $e->getMessage() . "\n";
}

echo "\nStep 2: Testing ItemImporter...\n";

try {
    // Login as a test user if needed (adjust user ID as needed)
    $user = \App\Models\User::first();
    if (!$user) {
        echo "❌ ERROR: No users found in database. Please seed users first.\n";
        exit(1);
    }
    
    \Illuminate\Support\Facades\Auth::login($user);
    echo "  ✓ Authenticated as: {$user->email}\n";
    
    // Run the importer
    $importer = new ItemImporter();
    $result = $importer->import($testRows, 'test_variant_import.xlsx', 'storage/test/');
    
    echo "  ✓ Import completed\n";
    echo "    - Created: {$result['created_count']}\n";
    echo "    - Updated: {$result['updated_count']}\n";
    echo "    - Errors: {$result['error_count']}\n";
    
    if ($result['error_count'] > 0) {
        echo "\n  ⚠️ Errors encountered:\n";
        foreach ($result['errors'] as $error) {
            echo "    - Row {$error['row']}: {$error['error']}\n";
        }
    }
    
} catch (\Exception $e) {
    echo "❌ ERROR during import: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}

echo "\nStep 3: Verifying variant IDs...\n";

try {
    $importedItem = Item::where('sku', 'TEST-COFFEE-001')->first();
    
    if (!$importedItem) {
        echo "❌ FAILED: Item was not created\n";
        exit(1);
    }
    
    echo "  ✓ Item found: {$importedItem->name}\n";
    
    // Check variant_option_json
    $variants = $importedItem->variant_option_json;
    
    if (empty($variants)) {
        echo "❌ FAILED: No variants found in variant_option_json\n";
        exit(1);
    }
    
    if (!is_array($variants)) {
        $variants = json_decode($variants, true);
    }
    
    echo "  ✓ Found " . count($variants) . " variants\n\n";
    
    // Validate each variant has required fields
    $allValid = true;
    foreach ($variants as $index => $variant) {
        echo "  Variant " . ($index + 1) . ": {$variant['name']}\n";
        
        // Check for 'id' field
        if (empty($variant['id'])) {
            echo "    ❌ FAILED: Missing 'id' field\n";
            $allValid = false;
        } else {
            echo "    ✓ id: {$variant['id']}\n";
            
            // Validate ULID format (26 characters, alphanumeric)
            if (strlen($variant['id']) !== 26) {
                echo "    ⚠️  WARNING: ID length is not 26 characters (ULID format)\n";
                $allValid = false;
            }
        }
        
        // Check for 'inventory_id' field
        if (!array_key_exists('inventory_id', $variant)) {
            echo "    ❌ FAILED: Missing 'inventory_id' field\n";
            $allValid = false;
        } else {
            $invId = $variant['inventory_id'] ?? 'null';
            echo "    ✓ inventory_id: {$invId}\n";
        }
        
        // Check other fields
        echo "    ✓ price: {$variant['price']}\n";
        echo "    ✓ cost: {$variant['cost']}\n";
        echo "    ✓ sku: {$variant['sku']}\n";
        echo "    ✓ barcode: {$variant['barcode']}\n";
        echo "\n";
    }
    
    if ($allValid) {
        echo "==========================================================\n";
        echo "✅ SUCCESS: All variants have proper IDs!\n";
        echo "==========================================================\n";
    } else {
        echo "==========================================================\n";
        echo "❌ FAILED: Some variants are missing required fields\n";
        echo "==========================================================\n";
        exit(1);
    }
    
} catch (\Exception $e) {
    echo "❌ ERROR during verification: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}

echo "\nStep 4: Cleanup...\n";
try {
    $importedItem->delete();
    echo "  ✓ Test item deleted\n";
} catch (\Exception $e) {
    echo "  ⚠️ Could not delete test item: " . $e->getMessage() . "\n";
}

echo "\n✅ Test completed successfully!\n";
