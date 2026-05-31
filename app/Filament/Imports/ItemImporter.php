<?php

namespace App\Filament\Imports;

use App\Models\Item;
use App\Models\Category;
use App\Models\Outlet;
use App\Models\Tax;
use App\Models\Modifier;
use App\Models\ItemRepresentation;
use App\Rules\UniqueBarcodeInCompany;
use Filament\Actions\Imports\Models\Import;
use Filament\Actions\Imports\Models\FailedImportRow;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\Uid\Ulid;

class ItemImporter
{
    protected array $errors = [];
    protected int $createdCount = 0;
    protected int $updatedCount = 0;
    protected int $ignoredCount = 0;
    protected ?Import $importRecord = null;

    /**
     * Import items from mapped rows
     */
    public function import(array $rows, string $fileName = 'import.xlsx', string $filePath = ''): array
    {
        $this->errors = [];
        $this->createdCount = 0;
        $this->updatedCount = 0;
        $this->ignoredCount = 0;

        // Create import record
        $this->importRecord = Import::create([
            'file_name' => $fileName,
            'file_path' => $filePath,
            'importer' => static::class,
            'total_rows' => count($rows),
            'processed_rows' => 0,
            'successful_rows' => 0,
            'user_id' => Auth::id(),
        ]);

        // Group by item name for variant handling
        $grouped = $this->groupByItemName($rows);

        foreach ($grouped as $itemName => $itemRows) {
            try {
                DB::beginTransaction();
                $result = $this->processItem($itemName, $itemRows);
                DB::commit();

                // Track result type
                if ($result === 'created') {
                    $this->createdCount++;
                } elseif ($result === 'updated') {
                    $this->updatedCount++;
                } else {
                    $this->ignoredCount++;
                }
            } catch (\Exception $e) {
                DB::rollBack();
                $rowNumber = $itemRows[0]['row_number'] ?? 0;
                $errorMessage = $this->formatErrorMessage($e, $itemName, $rowNumber);

                $this->errors[] = [
                    'row' => $rowNumber,
                    'item' => $itemName,
                    'error' => $errorMessage,
                    'data' => $itemRows[0] ?? [],
                ];

                // Store in failed_import_rows table
                FailedImportRow::create([
                    'import_id' => $this->importRecord->id,
                    'data' => $itemRows[0] ?? [],
                    'validation_error' => "Row {$rowNumber}: {$errorMessage}",
                ]);
            }
        }

        $successCount = $this->createdCount + $this->updatedCount;

        // Update import record with results
        $this->importRecord->update([
            'processed_rows' => $successCount + $this->ignoredCount + count($this->errors),
            'successful_rows' => $successCount,
            'completed_at' => now(),
        ]);

        return [
            'created_count' => $this->createdCount,
            'updated_count' => $this->updatedCount,
            'ignored_count' => $this->ignoredCount,
            'success_count' => $successCount,
            'error_count' => count($this->errors),
            'errors' => $this->errors,
            'import_id' => $this->importRecord->id,
        ];
    }

    /**
     * Format error message with specific field info
     */
    protected function formatErrorMessage(\Exception $e, string $itemName, int $rowNumber): string
    {
        $message = $e->getMessage();

        // Parse SQL errors for better messages
        if (str_contains($message, 'Duplicate entry')) {
            if (preg_match("/Duplicate entry '(.+)' for key '(.+)'/", $message, $matches)) {
                $value = $matches[1];
                $key = $matches[2];
                if (str_contains($key, 'sku')) {
                    return "SKU '{$value}' already exists";
                }
                if (str_contains($key, 'barcode')) {
                    return "Barcode '{$value}' already exists";
                }
                return "Duplicate value '{$value}' for {$key}";
            }
        }

        if (str_contains($message, 'Data truncated')) {
            if (preg_match("/column '(.+)'/", $message, $matches)) {
                return "Invalid value for field '{$matches[1]}'";
            }
        }

        if (str_contains($message, 'cannot be null')) {
            if (preg_match("/Column '(.+)' cannot be null/", $message, $matches)) {
                return "Required field '{$matches[1]}' is missing";
            }
        }

        if (str_contains($message, 'foreign key constraint')) {
            return "Invalid reference - related record not found";
        }

        // Return cleaned message
        return str_replace(['SQLSTATE[', ']'], '', substr($message, 0, 200));
    }

    /**
     * Group rows by item name
     * Rows with empty item name but with variant name inherit from previous row's item name
     */
    protected function groupByItemName(array $rows): array
    {
        $grouped = [];
        $lastItemName = '';

        foreach ($rows as $index => $row) {
            $row['row_number'] = $index + 2; // Excel 1-indexed + header

            $itemName = trim($row['item_name'] ?? $row['name'] ?? '');
            $variantName = trim($row['variant_name'] ?? '');

            // If no item name but has variant name, use the last item name
            if (empty($itemName) && !empty($variantName) && !empty($lastItemName)) {
                $itemName = $lastItemName;
            }

            if (empty($itemName)) {
                // Skip completely empty rows
                if (empty($variantName)) {
                    continue;
                }
                $this->errors[] = [
                    'row' => $row['row_number'],
                    'item' => '(empty)',
                    'error' => 'Item Name is required',
                    'data' => $row,
                ];

                // Store in failed_import_rows
                if ($this->importRecord) {
                    FailedImportRow::create([
                        'import_id' => $this->importRecord->id,
                        'data' => $row,
                        'validation_error' => "Row {$row['row_number']}: Item Name is required",
                    ]);
                }
                continue;
            }

            $lastItemName = $itemName;
            $grouped[$itemName][] = $row;
        }

        return $grouped;
    }

    /**
     * Process a single item (with potential variants)
     * Returns: 'created', 'updated', or 'ignored'
     */
    protected function processItem(string $itemName, array $itemRows): string
    {
        $staff = Auth::user()->staff;
        $companyId = $staff->company_id;
        $firstRow = $itemRows[0];

        // Check for existing item by SKU, barcode, or name
        $existingItem = null;
        $sku = trim($firstRow['sku'] ?? '');
        $barcode = trim($firstRow['barcode'] ?? '');

        // First try to match by SKU (most specific)
        if (!empty($sku)) {
            $existingItem = Item::where('sku', $sku)
                ->whereHas('outlets', fn($q) => $q->where('company_id', $companyId))
                ->first();
        }

        // Then try to match by barcode
        if (!$existingItem && !empty($barcode)) {
            $existingItem = Item::where('barcode', $barcode)
                ->whereHas('outlets', fn($q) => $q->where('company_id', $companyId))
                ->first();
        }

        // Finally, try to match by item name (same company)
        if (!$existingItem) {
            $existingItem = Item::where('name', $itemName)
                ->whereHas('outlets', fn($q) => $q->where('company_id', $companyId))
                ->first();
        }

        // Handle category
        $categoryId = null;
        $categoryName = trim($firstRow['category'] ?? '');
        if (!empty($categoryName)) {
            $category = Category::firstOrCreate(
                ['company_id' => $companyId, 'name' => $categoryName],
                ['color' => '#6B7280']
            );
            $categoryId = $category->id;
        }

        // Parse sold_by
        $soldBy = $firstRow['sold_by'] ?? 1;
        $soldBy = is_numeric($soldBy) ? (int)$soldBy : 1;

        // Parse tracking_enabled
        $trackingEnabled = $firstRow['tracking_enabled'] ?? $firstRow['enable_inventory'] ?? $firstRow['enable_inventory_tracking'] ?? false;
        $trackingEnabled = in_array(strtolower(trim((string)$trackingEnabled)), ['1', 'true', 'yes'], true);

        // Build item data
        $itemData = [
            'name' => $itemName,
            'category_id' => $categoryId,
            'barcode' => $barcode ?: null,
            'sku' => $sku ?: null,
            'description' => trim($firstRow['description'] ?? ''),
            'sold_by' => $soldBy,
            'tracking_enabled' => $trackingEnabled,
        ];

        // Handle variants
        $hasVariants = false;
        $variants = [];

        foreach ($itemRows as $row) {
            $variantName = trim($row['variant_name'] ?? '');

            if (!empty($variantName)) {
                $hasVariants = true;
                $variants[] = [
                    'id' => Ulid::generate(),  // Generate unique ID for each variant
                    'name' => $variantName,
                    'price' => (float)($row['variant_price'] ?? 0),
                    'cost' => (float)($row['variant_cost'] ?? 0),
                    'sku' => trim($row['variant_sku'] ?? ''),
                    'barcode' => trim($row['variant_barcode'] ?? ''),
                    'inventory_id' => null,  // Will be set when tracking is enabled
                ];
            }
        }

        // Set price/cost for non-variant items
        if (!$hasVariants) {
            $itemData['price'] = (float)($firstRow['selling_price'] ?? $firstRow['price'] ?? 0);
            $itemData['cost'] = (float)($firstRow['cost_price'] ?? $firstRow['cost'] ?? 0);
        }

        if (!empty($variants)) {
            $itemData['variant_option_json'] = $variants;
        }

        // Validate barcodes before creating/updating
        $this->validateBarcodes($barcode, $variants, $existingItem, $companyId, $firstRow['row_number'] ?? 0);

        // Create or update item - collect changes but don't log yet
        $actionType = 'created';
        $fieldChanges = [];

        if ($existingItem) {
            // Get the changes
            $fieldChanges = $this->getChanges($existingItem, $itemData);

            if (!empty($fieldChanges)) {
                $existingItem->update($itemData);
                $actionType = 'updated';
            } else {
                $actionType = 'ignored';
            }
            $item = $existingItem;
        } else {
            $item = Item::create($itemData);
            $actionType = 'created';
        }

        // Track relationship changes
        $relationshipChanges = [];

        // Handle outlets with validation and change tracking
        $outletNames = trim($firstRow['outlets'] ?? '');
        $allOutlets = Outlet::where('company_id', $companyId)->pluck('id', 'name');
        $currentOutletIds = $item->outlets()->pluck('outlets.id')->toArray();

        // Check for "All Outlets" keyword (case-insensitive)
        if (empty($outletNames) || strtolower($outletNames) === 'all outlets' || strtolower($outletNames) === 'all') {
            $newOutletIds = $allOutlets->values()->toArray();
        } else {
            $requestedNames = array_map('trim', explode('|', $outletNames));
            $foundOutlets = $allOutlets->filter(fn($id, $name) => in_array($name, $requestedNames));
            $notFoundNames = array_diff($requestedNames, $allOutlets->keys()->toArray());

            if ($foundOutlets->isEmpty()) {
                throw new \Exception("Outlets not found: " . implode(', ', $requestedNames));
            }

            if (!empty($notFoundNames)) {
                $this->addWarning($firstRow['row_number'] ?? 0, "Outlets not found: " . implode(', ', $notFoundNames));
            }

            $newOutletIds = $foundOutlets->values()->toArray();
        }

        // Track outlet changes
        $addedOutlets = array_diff($newOutletIds, $currentOutletIds);
        if (!empty($addedOutlets)) {
            $addedNames = Outlet::whereIn('id', $addedOutlets)->pluck('name')->toArray();
            $relationshipChanges['Outlets Added'] = implode(', ', $addedNames);
        }
        $item->outlets()->syncWithoutDetaching($newOutletIds);

        // Handle taxes with validation and change tracking
        $taxNames = trim($firstRow['taxes'] ?? '');
        if (!empty($taxNames)) {
            $requestedNames = array_map('trim', explode('|', $taxNames));
            $companyOutletIds = Outlet::where('company_id', $companyId)->pluck('id');
            $currentTaxIds = $item->taxes()->pluck('taxes.id')->toArray();

            $foundTaxes = Tax::whereIn('name', $requestedNames)
                ->whereHas('outlets', function ($query) use ($companyOutletIds) {
                    $query->whereIn('outlets.id', $companyOutletIds);
                })
                ->pluck('id', 'name');

            $notFoundNames = array_diff($requestedNames, $foundTaxes->keys()->toArray());

            if ($foundTaxes->isEmpty()) {
                throw new \Exception("Taxes not found: " . implode(', ', $requestedNames) . ". Make sure the tax is assigned to at least one outlet.");
            }

            if (!empty($notFoundNames)) {
                $this->addWarning($firstRow['row_number'] ?? 0, "Taxes not found: " . implode(', ', $notFoundNames));
            }

            $newTaxIds = $foundTaxes->values()->toArray();
            $addedTaxes = array_diff($newTaxIds, $currentTaxIds);
            if (!empty($addedTaxes)) {
                $addedNames = Tax::whereIn('id', $addedTaxes)->pluck('name')->toArray();
                $relationshipChanges['Taxes Added'] = implode(', ', $addedNames);
            }

            $item->taxes()->syncWithoutDetaching($newTaxIds);
        }

        // Handle modifiers with validation and change tracking
        $modifierNames = trim($firstRow['modifiers'] ?? '');
        if (!empty($modifierNames)) {
            $requestedNames = array_map('trim', explode('|', $modifierNames));
            $companyOutletIds = Outlet::where('company_id', $companyId)->pluck('id');
            $currentModifierIds = $item->modifiers()->pluck('modifiers.id')->toArray();

            $foundModifiers = Modifier::whereIn('name', $requestedNames)
                ->whereHas('outlets', function ($query) use ($companyOutletIds) {
                    $query->whereIn('outlets.id', $companyOutletIds);
                })
                ->pluck('id', 'name');

            $notFoundNames = array_diff($requestedNames, $foundModifiers->keys()->toArray());

            if ($foundModifiers->isEmpty()) {
                throw new \Exception("Modifiers not found: " . implode(', ', $requestedNames));
            }

            if (!empty($notFoundNames)) {
                $this->addWarning($firstRow['row_number'] ?? 0, "Modifiers not found: " . implode(', ', $notFoundNames));
            }

            $newModifierIds = $foundModifiers->values()->toArray();
            $addedModifiers = array_diff($newModifierIds, $currentModifierIds);
            if (!empty($addedModifiers)) {
                $addedNames = Modifier::whereIn('id', $addedModifiers)->pluck('name')->toArray();
                $relationshipChanges['Modifiers Added'] = implode(', ', $addedNames);
            }

            $item->modifiers()->syncWithoutDetaching($newModifierIds);
        }

        // If relationship changes happened, it's an update even if field data didn't change
        if (!empty($relationshipChanges) && $actionType === 'ignored') {
            $actionType = 'updated';
        }

        // Log all changes together (field changes + relationship changes)
        if ($actionType === 'created') {
            $this->logCreation($firstRow['row_number'] ?? 0, $itemName);
        } elseif ($actionType === 'updated') {
            $this->logAllChanges($firstRow['row_number'] ?? 0, $itemName, $fieldChanges, $relationshipChanges);
        }

        // Create item representation if needed
        if (!$item->item_representation_id) {
            $representation = ItemRepresentation::create([
                'color' => '#cccccc',
                'shape' => 1,
                'use_image' => false,
            ]);
            $item->update(['item_representation_id' => $representation->id]);
        }

        // Enable tracking if requested
        if ($item->tracking_enabled) {
            // Check if inventory already exists for this item
            $hasInventory = $item->inventory_id;

            // For variant items, check if any variant has inventory_id
            if (!$hasInventory && !empty($item->variant_option_json)) {
                $variantInventoryIds = array_filter(
                    array_column($item->variant_option_json, 'inventory_id')
                );
                $hasInventory = !empty($variantInventoryIds);
            }

            if (!$hasInventory) {
                $item->enableTracking();
            }
        }

        return $actionType;
    }

    /**
     * Get the changes between existing item and new data
     * Returns array of ['field' => ['old' => x, 'new' => y]]
     */
    protected function getChanges(Item $existingItem, array $newData): array
    {
        $changes = [];
        $fieldLabels = [
            'name' => 'Name',
            'category_id' => 'Category',
            'barcode' => 'Barcode',
            'sku' => 'SKU',
            'description' => 'Description',
            'sold_by' => 'Sold By',
            'tracking_enabled' => 'Inventory Tracking',
            'price' => 'Price',
            'cost' => 'Cost',
        ];

        foreach ($newData as $key => $value) {
            // Skip variant_option_json - we don't track variant changes as they're complex
            if ($key === 'variant_option_json') continue;

            // Skip null/empty values
            if ($value === null || $value === '') continue;

            $currentValue = $existingItem->$key;
            $label = $fieldLabels[$key] ?? $key;

            // Compare values (cast to string for safe comparison)
            if ((string)$currentValue !== (string)$value) {
                $changes[$label] = [
                    'old' => $currentValue ?? '(empty)',
                    'new' => $value ?? '(empty)',
                ];
            }
        }

        return $changes;
    }

    /**
     * Check if the new data differs from the existing item
     */
    protected function hasChanges(Item $existingItem, array $newData): bool
    {
        return !empty($this->getChanges($existingItem, $newData));
    }

    /**
     * Log all changes (field changes + relationship changes) in a single entry
     */
    protected function logAllChanges(int $rowNumber, string $itemName, array $fieldChanges, array $relationshipChanges): void
    {
        if (!$this->importRecord) return;
        if (empty($fieldChanges) && empty($relationshipChanges)) return;

        $changeLines = [];

        // Format field changes
        foreach ($fieldChanges as $field => $values) {
            $changeLines[] = "{$field}: {$values['old']} → {$values['new']}";
        }

        // Format relationship changes
        foreach ($relationshipChanges as $field => $value) {
            $changeLines[] = "{$field}: {$value}";
        }

        FailedImportRow::create([
            'import_id' => $this->importRecord->id,
            'data' => [
                'type' => 'updated',
                'item_name' => $itemName,
                'changes' => $fieldChanges,
                'relationship_changes' => $relationshipChanges,
            ],
            'validation_error' => "Row {$rowNumber} UPDATED: {$itemName}\n" . implode("\n", $changeLines),
        ]);
    }

    /**
     * Log creation of a new item
     */
    protected function logCreation(int $rowNumber, string $itemName): void
    {
        if (!$this->importRecord) return;

        FailedImportRow::create([
            'import_id' => $this->importRecord->id,
            'data' => [
                'type' => 'created',
                'item_name' => $itemName,
            ],
            'validation_error' => "Row {$rowNumber} CREATED: {$itemName}",
        ]);
    }

    /**
     * Add a warning (non-fatal) to the import results
     */
    protected function addWarning(int $rowNumber, string $message): void
    {
        if (!$this->importRecord) return;

        FailedImportRow::create([
            'import_id' => $this->importRecord->id,
            'data' => ['type' => 'warning'],
            'validation_error' => "Row {$rowNumber} WARNING: {$message}",
        ]);
    }

    /**
     * Validate barcodes to prevent duplicates across the company
     */
    protected function validateBarcodes($mainBarcode, array $variants, $existingItem, $companyId, $rowNumber): void
    {
        $errors = [];

        // Validate main item barcode
        if (!empty($mainBarcode)) {
            $validator = Validator::make(
                ['barcode' => $mainBarcode],
                ['barcode' => [new UniqueBarcodeInCompany($companyId, $existingItem?->id, 'items')]]
            );

            if ($validator->fails()) {
                $errors[] = "Item barcode '{$mainBarcode}': " . $validator->errors()->first('barcode');
            }

            // Check if main barcode conflicts with any variant barcode in the import
            foreach ($variants as $variant) {
                if (!empty($variant['barcode']) && $variant['barcode'] === $mainBarcode) {
                    $errors[] = "Item barcode '{$mainBarcode}' cannot be the same as variant barcode (variant: {$variant['name']})";
                    break;
                }
            }
        }

        // Validate variant barcodes
        $variantBarcodes = [];
        foreach ($variants as $index => $variant) {
            $variantBarcode = $variant['barcode'] ?? '';

            if (empty($variantBarcode)) {
                continue;
            }

            // Check for duplicate variant barcodes within the import
            if (isset($variantBarcodes[$variantBarcode])) {
                $errors[] = "Variant barcode '{$variantBarcode}' is used multiple times in this import (variant: {$variant['name']})";
                continue;
            }
            $variantBarcodes[$variantBarcode] = true;

            // Validate against existing barcodes in the company
            $validator = Validator::make(
                ['barcode' => $variantBarcode],
                ['barcode' => [new UniqueBarcodeInCompany($companyId, $existingItem?->id, 'items')]]
            );

            if ($validator->fails()) {
                $errors[] = "Variant barcode '{$variantBarcode}' (variant: {$variant['name']}): " . $validator->errors()->first('barcode');
            }
        }

        // Throw exception if any validation errors found
        if (!empty($errors)) {
            throw new \Exception("Barcode validation failed:\n" . implode("\n", $errors));
        }
    }
}
