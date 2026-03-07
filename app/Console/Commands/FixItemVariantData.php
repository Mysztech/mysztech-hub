<?php

namespace App\Console\Commands;

use App\Models\Item;
use App\Models\Inventory;
use Illuminate\Console\Command;
use Symfony\Component\Uid\Ulid;

class FixItemVariantData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'items:fix-variant-data {--dry-run : Run without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix corrupted item data: validate price/cost/inventory_id based on variants, create missing inventory records';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $isDryRun = $this->option('dry-run');

        if ($isDryRun) {
            $this->info('🔍 DRY RUN MODE - No changes will be made');
            $this->newLine();
        }

        $totalFixed = 0;

        // 1. Fix items with variants that have price/cost/inventory_id at item level
        // When variants are enabled, these fields should ONLY be in variant_option_json, not at item level
        $this->info('📊 [1/5] Checking items with variants that have orphaned price/cost/inventory_id...');
        $itemsWithVariants = Item::where('variants_enabled', true)
            ->where(function ($query) {
                $query->whereNotNull('price')
                    ->orWhereNotNull('cost')
                    ->orWhereNotNull('inventory_id');
            })
            ->get();

        if ($itemsWithVariants->isNotEmpty()) {
            $this->warn("Found {$itemsWithVariants->count()} items with variants that have orphaned price/cost/inventory_id");
            $this->table(
                ['ID', 'Name', 'Price', 'Cost', 'Inventory ID', 'Tracking', 'Variant Count'],
                $itemsWithVariants->map(function ($item) {
                    return [
                        $item->id,
                        $item->name,
                        $item->price ?? 'null',
                        $item->cost ?? 'null',
                        $item->inventory_id ?? 'null',
                        $item->tracking_enabled ? 'Yes' : 'No',
                        count($item->variant_option_json ?? []),
                    ];
                })->toArray()
            );

            if (!$isDryRun && $this->confirm('Clear price, cost, and inventory_id for these items?', true)) {
                foreach ($itemsWithVariants as $item) {
                    $item->update([
                        'price' => null,
                        'cost' => null,
                        'inventory_id' => null,
                    ]);
                }
                $this->info("✅ Fixed {$itemsWithVariants->count()} items");
                $totalFixed += $itemsWithVariants->count();
            }
        } else {
            $this->info('✅ No issues found');
        }
        $this->newLine();

        // 2. Create inventory for simple items (no variants) + tracking enabled that DON'T have inventory_id
        // These items should have inventory records but are missing them
        $this->info('📊 [2/5] Checking simple items with tracking enabled...');
        $simpleItemsWithoutInventory = Item::where('variants_enabled', false)
            ->where('tracking_enabled', true)
            ->whereNull('inventory_id')
            ->get();

        if ($simpleItemsWithoutInventory->isNotEmpty()) {
            $this->warn("Found {$simpleItemsWithoutInventory->count()} simple items with tracking enabled but NO inventory_id");
            $this->table(
                ['ID', 'Name', 'SKU', 'Price', 'Cost'],
                $simpleItemsWithoutInventory->take(10)->map(function ($item) {
                    return [
                        $item->id,
                        $item->name,
                        $item->sku ?? 'N/A',
                        $item->price ?? '0',
                        $item->cost ?? '0',
                    ];
                })->toArray()
            );

            if (!$isDryRun && $this->confirm('Create inventory records for these items?', true)) {
                $created = 0;
                $deleted = 0;
                foreach ($simpleItemsWithoutInventory as $item) {
                    $companyId = $item->category?->company_id;

                    if (!$companyId) {
                        $this->error("⚠️ Deleting {$item->name} - no company_id (corrupted)");
                        $item->delete();
                        $deleted++;
                        continue;
                    }

                    // Create inventory record
                    $inventory = Inventory::create([
                        'name' => $item->name . ($item->sku ? " ({$item->sku})" : ''),
                        'company_id' => $companyId,
                        'current_quantity' => 0,
                        'average_cost' => $item->cost ?? 0,
                        'selling_price' => $item->price ?? 0,
                        'last_cost' => $item->cost ?? 0,
                        'category_id' => $item->category_id,
                        'is_enabled' => true,
                    ]);

                    // Link inventory to item
                    $item->update(['inventory_id' => $inventory->id]);
                    $created++;
                }
                $this->info("✅ Created {$created} inventory records");
                if ($deleted > 0) {
                    $this->info("✅ Deleted {$deleted} corrupted items (no company_id)");
                }
                $totalFixed += $created + $deleted;
            }
        } else {
            $this->info('✅ No issues found');
        }

        $this->newLine();

        // 3. Create inventory for variants with tracking enabled that DON'T have inventory_id
        // Each variant should have its own inventory record when tracking is enabled
        $this->info('📊 [3/5] Checking variants with tracking enabled...');
        $variantsWithoutInventory = Item::where('variants_enabled', true)
            ->where('tracking_enabled', true)
            ->get()
            ->filter(function ($item) {
                $variants = $item->variant_option_json ?? [];
                foreach ($variants as $variant) {
                    if (!isset($variant['inventory_id']) || $variant['inventory_id'] === null) {
                        return true;
                    }
                }
                return false;
            });

        if ($variantsWithoutInventory->isNotEmpty()) {
            $this->warn("Found {$variantsWithoutInventory->count()} items with variants + tracking enabled missing inventory_id");

            if (!$isDryRun && $this->confirm('Create inventory records for these variants?', true)) {
                $created = 0;
                $deleted = 0;
                foreach ($variantsWithoutInventory as $item) {
                    $companyId = $item->category?->company_id;

                    if (!$companyId) {
                        $this->error("⚠️ Deleting {$item->name} - no company_id (corrupted)");
                        $item->delete();
                        $deleted++;
                        continue;
                    }

                    $variants = $item->variant_option_json;
                    $updated = false;

                    foreach ($variants as $index => &$variant) {
                        if (!isset($variant['inventory_id']) || $variant['inventory_id'] === null) {
                            // Create inventory record for this variant
                            $variantName = $item->name . ' - ' . ($variant['name'] ?? "Variant $index");

                            $inventory = Inventory::create([
                                'name' => $variantName,
                                'company_id' => $companyId,
                                'current_quantity' => 0,
                                'average_cost' => $variant['cost'] ?? 0,
                                'selling_price' => $variant['price'] ?? 0,
                                'last_cost' => $variant['cost'] ?? 0,
                                'category_id' => $item->category_id,
                                'is_enabled' => true,
                            ]);

                            $variant['inventory_id'] = $inventory->id;
                            $updated = true;
                            $created++;
                        }
                    }

                    if ($updated) {
                        $item->update(['variant_option_json' => $variants]);
                    }
                }
                $this->info("✅ Created {$created} inventory records for variants");
                if ($deleted > 0) {
                    $this->info("✅ Deleted {$deleted} corrupted items (no company_id)");
                }
                $totalFixed += $created + $deleted;
            }
        } else {
            $this->info('✅ No issues found');
        }

        $this->newLine();

        // 4. Find orphaned inventory records not linked to any item or variant
        $this->info('📊 [4/5] Checking for orphaned inventory records...');

        // Get all item inventory_ids
        $itemInventoryIds = Item::whereNotNull('inventory_id')->pluck('inventory_id')->toArray();

        // Get all variant inventory_ids from JSON
        $variantInventoryIds = [];
        Item::whereNotNull('variant_option_json')->get()->each(function ($item) use (&$variantInventoryIds) {
            $variants = $item->variant_option_json ?? [];
            foreach ($variants as $variant) {
                if (isset($variant['inventory_id']) && $variant['inventory_id']) {
                    $variantInventoryIds[] = $variant['inventory_id'];
                }
            }
        });

        // Merge and get unique IDs
        $allLinkedInventoryIds = array_unique(array_merge($itemInventoryIds, $variantInventoryIds));

        // Find inventories that are either:
        // 1. Not linked to any item/variant
        // 2. Have null company_id (corrupted data)
        $orphanedInventories = Inventory::where(function ($query) use ($allLinkedInventoryIds) {
            $query->whereNotIn('id', $allLinkedInventoryIds)
                ->orWhereNull('company_id');
        })->get();

        if ($orphanedInventories->isNotEmpty()) {
            $enabledCount = $orphanedInventories->where('is_enabled', true)->count();
            $disabledCount = $orphanedInventories->where('is_enabled', false)->count();
            $noCompanyCount = $orphanedInventories->whereNull('company_id')->count();

            $this->warn("Found {$orphanedInventories->count()} orphaned/corrupted inventory records");
            $this->comment("  - Enabled: {$enabledCount}");
            $this->comment("  - Disabled: {$disabledCount}");
            $this->comment("  - No company_id (corrupted): {$noCompanyCount}");

            $this->table(
                ['ID', 'Name', 'Company ID', 'Qty', 'Price', 'Cost', 'Enabled'],
                $orphanedInventories->take(20)->map(function ($inv) {
                    return [
                        $inv->id,
                        $inv->name,
                        $inv->company_id ?? 'NULL',
                        $inv->current_quantity ?? 0,
                        $inv->selling_price ?? 0,
                        $inv->average_cost ?? 0,
                        $inv->is_enabled ? 'Yes' : 'No',
                    ];
                })->toArray()
            );

            if (!$isDryRun && $this->confirm('Delete these orphaned/corrupted inventory records permanently?', true)) {
                $deleted = Inventory::where(function ($query) use ($allLinkedInventoryIds) {
                    $query->whereNotIn('id', $allLinkedInventoryIds)
                        ->orWhereNull('company_id');
                })->delete();

                $this->info("✅ Deleted {$deleted} orphaned/corrupted inventory records");
                $totalFixed += $deleted;
            }
        } else {
            $this->info('✅ No orphaned inventories found');
        }

        $this->newLine();

        // 5. Ensure all variants have their own ID
        $this->info('📊 [5/5] Checking variants for missing IDs...');
        $itemsWithVariantsMissingIds = Item::whereNotNull('variant_option_json')
            ->where('variant_option_json', '!=', '[]')
            ->get()
            ->filter(function ($item) {
                $variants = $item->variant_option_json ?? [];
                foreach ($variants as $variant) {
                    if (!isset($variant['id']) || $variant['id'] === null || $variant['id'] === '') {
                        return true;
                    }
                }
                return false;
            });

        if ($itemsWithVariantsMissingIds->isNotEmpty()) {
            $this->warn("Found {$itemsWithVariantsMissingIds->count()} items with variants missing IDs");
            $totalVariantsFixed = 0;

            if (!$isDryRun && $this->confirm('Generate ULIDs for variants missing IDs?', true)) {
                foreach ($itemsWithVariantsMissingIds as $item) {
                    $variants = $item->variant_option_json;
                    $updated = false;

                    foreach ($variants as $index => &$variant) {
                        if (!isset($variant['id']) || $variant['id'] === null || $variant['id'] === '') {
                            $variant['id'] = (string) Ulid::generate();
                            $updated = true;
                            $totalVariantsFixed++;
                            $this->info("  ✓ Generated ID for {$item->name} - Variant #{$index}");
                        }
                    }

                    if ($updated) {
                        $item->update(['variant_option_json' => $variants]);
                    }
                }
                $this->info("✅ Generated {$totalVariantsFixed} variant IDs");
                $totalFixed += $totalVariantsFixed;
            }
        } else {
            $this->info('✅ All variants have IDs');
        }

        $this->newLine();

        // Summary
        if ($totalFixed > 0) {
            $this->info("🎉 Fixed {$totalFixed} items total!");
        } else {
            $this->info('🎉 Data integrity check complete - no fixes needed!');
        }

        if ($isDryRun) {
            $this->warn('⚠️ This was a dry run. Run without --dry-run to apply changes.');
        }

        return Command::SUCCESS;
    }
}
