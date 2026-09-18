<?php

namespace App\Filament\Imports;

use App\Models\Category;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\ItemRepresentation;
use App\Models\Modifier;
use App\Models\Outlet;
use App\Models\Tax;
use App\Rules\UniqueBarcodeInCompany;
use App\Services\DataChangeEventService;
use Filament\Actions\Imports\Models\FailedImportRow;
use Filament\Actions\Imports\Models\Import;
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

    protected int $successfulRowCount = 0;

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
        $this->successfulRowCount = 0;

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

        // A bulk import can create/update hundreds of items; broadcasting a
        // Pusher event per row would flood POS devices. Devices pick up the
        // whole batch on their next manual sync instead (see the note shown
        // to the user in ListItems::processImport()).
        DataChangeEventService::withoutSync(function () use ($grouped) {
            foreach ($grouped as $itemName => $itemRows) {
                try {
                    DB::beginTransaction();
                    $result = $this->processItem($itemName, $itemRows);
                    DB::commit();

                    $this->successfulRowCount += count($itemRows);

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
                        'data' => array_merge($itemRows[0] ?? [], ['type' => 'error']),
                    ];

                    // Store in failed_import_rows table
                    FailedImportRow::create([
                        'import_id' => $this->importRecord->id,
                        'data' => array_merge($itemRows[0] ?? [], [
                            'type' => 'error',
                            'item_name' => $itemName,
                        ]),
                        'validation_error' => "Row {$rowNumber}: {$errorMessage}",
                    ]);
                }
            }
        });

        $successCount = $this->createdCount + $this->updatedCount;

        // Update import record with results
        $this->importRecord->update([
            'processed_rows' => count($rows),
            'successful_rows' => $this->successfulRowCount,
            'completed_at' => now(),
        ]);

        return [
            'created_count' => $this->createdCount,
            'updated_count' => $this->updatedCount,
            'ignored_count' => $this->ignoredCount,
            'success_count' => $successCount,
            'completed_count' => $successCount + $this->ignoredCount,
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
            return 'Invalid reference - related record not found';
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
            $row['row_number'] = $row['_row_number'] ?? $index + 2; // Excel 1-indexed + header
            unset($row['_row_number']);

            $itemName = trim($row['item_name'] ?? $row['name'] ?? '');
            $variantName = trim($row['variant_name'] ?? '');

            // If no item name but has variant name, use the last item name
            if (empty($itemName) && ! empty($variantName) && ! empty($lastItemName)) {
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
                    'data' => array_merge($row, ['type' => 'error']),
                ];

                // Store in failed_import_rows
                if ($this->importRecord) {
                    FailedImportRow::create([
                        'import_id' => $this->importRecord->id,
                        'data' => array_merge($row, ['type' => 'error']),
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
        if (! empty($sku)) {
            $existingItem = Item::where('sku', $sku)
                ->whereHas('outlets', fn ($q) => $q->where('company_id', $companyId))
                ->first();
        }

        // Then try to match by barcode
        if (! $existingItem && ! empty($barcode)) {
            $existingItem = Item::where('barcode', $barcode)
                ->whereHas('outlets', fn ($q) => $q->where('company_id', $companyId))
                ->first();
        }

        // Finally, try to match by item name (same company)
        if (! $existingItem) {
            $existingItem = Item::where('name', $itemName)
                ->whereHas('outlets', fn ($q) => $q->where('company_id', $companyId))
                ->first();
        }

        $originalVariantOptions = $existingItem?->variant_option_json ?? [];
        $originalVariantsEnabled = (bool) ($existingItem?->variants_enabled ?? false);
        $originalInventoryId = $existingItem?->inventory_id;

        // Empty cells deliberately do not overwrite existing values.
        $itemData = ['name' => $itemName];

        // Handle category
        $categoryName = trim($firstRow['category'] ?? '');
        if (! empty($categoryName)) {
            $category = Category::firstOrCreate(
                ['company_id' => $companyId, 'name' => $categoryName],
                ['color' => '#6B7280']
            );
            $itemData['category_id'] = $category->id;
        }

        foreach (['barcode' => $barcode, 'sku' => $sku] as $field => $value) {
            if ($value !== '') {
                $itemData[$field] = $value;
            }
        }

        if ($this->hasValue($firstRow, 'description')) {
            $itemData['description'] = trim($firstRow['description']);
        }

        if ($this->hasValue($firstRow, 'sold_by')) {
            $soldBy = (int) $firstRow['sold_by'];
            if (! in_array($soldBy, [1, 2], true)) {
                throw new \Exception('Sold By must be 1 (item) or 2 (measurement).');
            }
            $itemData['sold_by'] = $soldBy;
        }

        $trackingEnabled = $this->parseTrackingEnabled($firstRow);
        if ($trackingEnabled !== null) {
            $itemData['tracking_enabled'] = $trackingEnabled;
        }

        // Handle variants
        $hasVariants = false;
        $variants = [];

        foreach ($itemRows as $row) {
            if (trim($row['variant_name'] ?? '') !== '') {
                $hasVariants = true;
                break;
            }
        }

        if ($hasVariants) {
            $variants = $this->buildVariants($itemRows, $originalVariantOptions);
            $itemData['variant_option_json'] = $variants;
            $itemData['variants_enabled'] = true;
        } elseif (! $existingItem) {
            $itemData['variants_enabled'] = false;
        }

        // Set price/cost for non-variant items.
        if (! $hasVariants && ! $existingItem?->variants_enabled) {
            if ($this->hasValue($firstRow, 'selling_price', 'price')) {
                $itemData['price'] = (float) $this->firstValue($firstRow, 'selling_price', 'price');
            }
            if ($this->hasValue($firstRow, 'cost_price', 'cost')) {
                $itemData['cost'] = (float) $this->firstValue($firstRow, 'cost_price', 'cost');
            }
        }

        // Validate barcodes before creating/updating
        $this->validateBarcodes($barcode, $variants, $existingItem, $companyId, $firstRow['row_number'] ?? 0);

        // Create or update item - collect changes but don't log yet
        $actionType = 'created';
        $fieldChanges = [];

        if ($existingItem) {
            // Get the changes
            $fieldChanges = $this->getChanges($existingItem, $itemData);

            if (! empty($fieldChanges)) {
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
            $foundOutlets = $allOutlets->filter(fn ($id, $name) => in_array($name, $requestedNames));
            $notFoundNames = array_diff($requestedNames, $allOutlets->keys()->toArray());

            if ($foundOutlets->isEmpty()) {
                throw new \Exception('Outlets not found: '.implode(', ', $requestedNames));
            }

            if (! empty($notFoundNames)) {
                $this->addWarning($firstRow['row_number'] ?? 0, 'Outlets not found: '.implode(', ', $notFoundNames));
            }

            $newOutletIds = $foundOutlets->values()->toArray();
        }

        // Track outlet changes
        $addedOutlets = array_diff($newOutletIds, $currentOutletIds);
        if (! empty($addedOutlets)) {
            $addedNames = Outlet::whereIn('id', $addedOutlets)->pluck('name')->toArray();
            $relationshipChanges['Outlets Added'] = implode(', ', $addedNames);
        }
        $item->outlets()->syncWithoutDetaching($newOutletIds);

        // Handle taxes with validation and change tracking
        $taxNames = trim($firstRow['taxes'] ?? '');
        if (! empty($taxNames)) {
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
                throw new \Exception('Taxes not found: '.implode(', ', $requestedNames).'. Make sure the tax is assigned to at least one outlet.');
            }

            if (! empty($notFoundNames)) {
                $this->addWarning($firstRow['row_number'] ?? 0, 'Taxes not found: '.implode(', ', $notFoundNames));
            }

            $newTaxIds = $foundTaxes->values()->toArray();
            $addedTaxes = array_diff($newTaxIds, $currentTaxIds);
            if (! empty($addedTaxes)) {
                $addedNames = Tax::whereIn('id', $addedTaxes)->pluck('name')->toArray();
                $relationshipChanges['Taxes Added'] = implode(', ', $addedNames);
            }

            $item->taxes()->syncWithoutDetaching($newTaxIds);
        }

        // Handle modifiers with validation and change tracking
        $modifierNames = trim($firstRow['modifiers'] ?? '');
        if (! empty($modifierNames)) {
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
                throw new \Exception('Modifiers not found: '.implode(', ', $requestedNames));
            }

            if (! empty($notFoundNames)) {
                $this->addWarning($firstRow['row_number'] ?? 0, 'Modifiers not found: '.implode(', ', $notFoundNames));
            }

            $newModifierIds = $foundModifiers->values()->toArray();
            $addedModifiers = array_diff($newModifierIds, $currentModifierIds);
            if (! empty($addedModifiers)) {
                $addedNames = Modifier::whereIn('id', $addedModifiers)->pluck('name')->toArray();
                $relationshipChanges['Modifiers Added'] = implode(', ', $addedNames);
            }

            $requiredModifierNum = $this->requiredModifierNum($firstRow);
            if ($requiredModifierNum === null) {
                $item->modifiers()->syncWithoutDetaching($newModifierIds);
            } else {
                $modifierSyncData = [];
                foreach ($newModifierIds as $modifierId) {
                    $modifierSyncData[$modifierId] = ['required_num' => $requiredModifierNum];
                }
                $item->modifiers()->syncWithoutDetaching($modifierSyncData);
                $relationshipChanges['Required Modifiers'] = (string) $requiredModifierNum;
            }
        }

        // If relationship changes happened, it's an update even if field data didn't change
        if (! empty($relationshipChanges) && $actionType === 'ignored') {
            $actionType = 'updated';
        }

        // Log all changes together (field changes + relationship changes)
        if ($actionType === 'created') {
            $this->logCreation($firstRow['row_number'] ?? 0, $itemName);
        } elseif ($actionType === 'updated') {
            $this->logAllChanges($firstRow['row_number'] ?? 0, $itemName, $fieldChanges, $relationshipChanges);
        }

        // Create item representation if needed
        if (! $item->item_representation_id) {
            $representation = ItemRepresentation::create([
                'color' => '#cccccc',
                'shape' => 1,
                'use_image' => false,
            ]);
            $item->update(['item_representation_id' => $representation->id]);
        }

        // Keep inventories aligned with imported variants and tracking state.
        if ($item->tracking_enabled) {
            $item->enableTracking($originalVariantOptions);
            $this->disableReplacedSimpleInventory($item, $originalVariantsEnabled, $originalInventoryId);
            $this->disableRemovedVariantInventories($originalVariantOptions, $item);
        } elseif (array_key_exists('tracking_enabled', $itemData)) {
            $this->disableItemInventories($item, $originalVariantOptions);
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
            if ($key === 'variant_option_json') {
                if ($this->variantsChanged($existingItem->variant_option_json ?? [], $value)) {
                    $changes['Variants'] = [
                        'old' => count($existingItem->variant_option_json ?? []).' variants',
                        'new' => count($value).' variants',
                    ];
                }

                continue;
            }

            // Skip null/empty values
            if ($value === null || $value === '') {
                continue;
            }

            $currentValue = $existingItem->$key;
            $label = $fieldLabels[$key] ?? $key;

            // Compare values (cast to string for safe comparison)
            if ((string) $currentValue !== (string) $value) {
                $changes[$label] = [
                    'old' => $currentValue ?? '(empty)',
                    'new' => $value ?? '(empty)',
                ];
            }
        }

        return $changes;
    }

    protected function hasValue(array $row, string ...$keys): bool
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row) && trim((string) $row[$key]) !== '') {
                return true;
            }
        }

        return false;
    }

    protected function firstValue(array $row, string ...$keys): mixed
    {
        foreach ($keys as $key) {
            if ($this->hasValue($row, $key)) {
                return $row[$key];
            }
        }

        return null;
    }

    protected function parseTrackingEnabled(array $row): ?bool
    {
        $value = $this->firstValue($row, 'tracking_enabled', 'enable_inventory', 'enable_inventory_tracking');
        if ($value === null) {
            return null;
        }

        $normalized = strtolower(trim((string) $value));
        if (in_array($normalized, ['1', 'true', 'yes'], true)) {
            return true;
        }
        if (in_array($normalized, ['0', 'false', 'no'], true)) {
            return false;
        }

        throw new \Exception('Enable Inventory must be 1/0, yes/no, or true/false.');
    }

    protected function buildVariants(array $itemRows, array $existingVariants): array
    {
        $variants = [];
        $usedIds = [];

        foreach ($itemRows as $row) {
            $name = trim($row['variant_name'] ?? '');
            if ($name === '') {
                continue;
            }

            $sku = trim($row['variant_sku'] ?? '');
            $barcode = trim($row['variant_barcode'] ?? '');
            $matchedVariant = $this->findMatchingVariant($existingVariants, $usedIds, $sku, $barcode, $name);

            $variants[] = [
                'id' => $matchedVariant['id'] ?? Ulid::generate(),
                'name' => $name,
                'price' => $this->hasValue($row, 'variant_price') ? (float) $row['variant_price'] : (float) ($matchedVariant['price'] ?? 0),
                'cost' => $this->hasValue($row, 'variant_cost') ? (float) $row['variant_cost'] : (float) ($matchedVariant['cost'] ?? 0),
                'sku' => $sku !== '' ? $sku : ($matchedVariant['sku'] ?? ''),
                'barcode' => $barcode !== '' ? $barcode : ($matchedVariant['barcode'] ?? ''),
                'inventory_id' => $matchedVariant['inventory_id'] ?? null,
            ];

            if (! empty($matchedVariant['id'])) {
                $usedIds[] = $matchedVariant['id'];
            }
        }

        return $variants;
    }

    protected function findMatchingVariant(array $existingVariants, array $usedIds, string $sku, string $barcode, string $name): ?array
    {
        foreach ([$sku, $barcode, $name] as $index => $needle) {
            if ($needle === '') {
                continue;
            }

            $field = match ($index) {
                0 => 'sku',
                1 => 'barcode',
                default => 'name',
            };

            foreach ($existingVariants as $variant) {
                if (! in_array($variant['id'] ?? null, $usedIds, true) && trim((string) ($variant[$field] ?? '')) === $needle) {
                    return $variant;
                }
            }
        }

        return null;
    }

    protected function variantsChanged(array $existingVariants, array $newVariants): bool
    {
        $normalise = static function (array $variants): array {
            return array_map(static function (array $variant): array {
                unset($variant['inventory_id']);
                foreach (['id', 'name', 'sku', 'barcode', 'price', 'cost'] as $field) {
                    if (array_key_exists($field, $variant)) {
                        $variant[$field] = (string) $variant[$field];
                    }
                }
                ksort($variant);

                return $variant;
            }, $variants);
        };

        return $normalise($existingVariants) !== $normalise($newVariants);
    }

    protected function requiredModifierNum(array $row): ?int
    {
        $value = $this->firstValue($row, 'required_modifier_num', 'required_num');
        if ($value === null) {
            return null;
        }
        if (filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) === false) {
            throw new \Exception('Required Modifier Num must be a non-negative whole number.');
        }

        return (int) $value;
    }

    protected function disableRemovedVariantInventories(array $originalVariants, Item $item): void
    {
        if (! $item->variants_enabled) {
            return;
        }

        $currentVariantIds = array_filter(array_column($item->variant_option_json ?? [], 'id'));
        $removedInventoryIds = collect($originalVariants)
            ->reject(fn (array $variant) => in_array($variant['id'] ?? null, $currentVariantIds, true))
            ->pluck('inventory_id')
            ->filter()
            ->all();

        if ($removedInventoryIds !== []) {
            Inventory::whereIn('id', $removedInventoryIds)->update(['is_enabled' => false]);
        }
    }

    protected function disableReplacedSimpleInventory(Item $item, bool $originalVariantsEnabled, ?string $originalInventoryId): void
    {
        if (! $item->variants_enabled || $originalVariantsEnabled || ! $originalInventoryId) {
            return;
        }

        Inventory::whereKey($originalInventoryId)->update(['is_enabled' => false]);
        if ($item->inventory_id === $originalInventoryId) {
            $item->update(['inventory_id' => null]);
        }
    }

    protected function disableItemInventories(Item $item, array $originalVariants): void
    {
        $inventoryIds = array_filter([
            $item->inventory_id,
            ...array_column($item->variant_option_json ?? [], 'inventory_id'),
            ...array_column($originalVariants, 'inventory_id'),
        ]);

        if ($inventoryIds !== []) {
            Inventory::whereIn('id', array_unique($inventoryIds))->update(['is_enabled' => false]);
        }
    }

    /**
     * Check if the new data differs from the existing item
     */
    protected function hasChanges(Item $existingItem, array $newData): bool
    {
        return ! empty($this->getChanges($existingItem, $newData));
    }

    /**
     * Log all changes (field changes + relationship changes) in a single entry
     */
    protected function logAllChanges(int $rowNumber, string $itemName, array $fieldChanges, array $relationshipChanges): void
    {
        if (! $this->importRecord) {
            return;
        }
        if (empty($fieldChanges) && empty($relationshipChanges)) {
            return;
        }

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
            'validation_error' => "Row {$rowNumber} UPDATED: {$itemName}\n".implode("\n", $changeLines),
        ]);
    }

    /**
     * Log creation of a new item
     */
    protected function logCreation(int $rowNumber, string $itemName): void
    {
        if (! $this->importRecord) {
            return;
        }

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
        if (! $this->importRecord) {
            return;
        }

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
        if (! empty($mainBarcode)) {
            $validator = Validator::make(
                ['barcode' => $mainBarcode],
                ['barcode' => [new UniqueBarcodeInCompany($companyId, $existingItem?->id, 'items')]]
            );

            if ($validator->fails()) {
                $errors[] = "Item barcode '{$mainBarcode}': ".$validator->errors()->first('barcode');
            }

            // Check if main barcode conflicts with any variant barcode in the import
            foreach ($variants as $variant) {
                if (! empty($variant['barcode']) && $variant['barcode'] === $mainBarcode) {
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
                $errors[] = "Variant barcode '{$variantBarcode}' (variant: {$variant['name']}): ".$validator->errors()->first('barcode');
            }
        }

        // Throw exception if any validation errors found
        if (! empty($errors)) {
            throw new \Exception("Barcode validation failed:\n".implode("\n", $errors));
        }
    }
}
