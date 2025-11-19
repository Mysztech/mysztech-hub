<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CleanOrphanInventories extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventories:clean';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remove orphan inventories not linked to items or variants';

    /**
     * Execute the console command.
     */
    public function handle()
    {

        $this->info("Scanning for orphan inventories...");
        
        // Step 1: get all inventory IDs
        $allInventoryIds = \App\Models\Inventory::pluck('id')->toArray();

        // Step 2: get inventory IDs used in item.inventory_id
        $usedInventoryIds = \App\Models\Item::whereNotNull('inventory_id')
            ->pluck('inventory_id')
            ->toArray();

        // Step 3: scan variant_option_json for used inventory IDs
        $items = \App\Models\Item::whereNotNull('variant_option_json')->get();

        foreach ($items as $item) {
            $variants = $item->variant_option_json;

            if (is_array($variants)) {
                foreach ($variants as $variant) {
                    if (isset($variant['inventory_id'])) {
                        $usedInventoryIds[] = $variant['inventory_id'];
                    }
                }
            }
        }

        // Remove duplicates
        $usedInventoryIds = array_unique($usedInventoryIds);

        // Step 4: find unused inventories
        $inventoriesToDelete = array_diff($allInventoryIds, $usedInventoryIds);

        if (empty($inventoriesToDelete)) {
            $this->info("No orphan inventories found!");
            return;
        }

        $this->warn("Found " . count($inventoriesToDelete) . " orphan inventories.");

        // Step 5: Delete related records first
        $deletedCount = 0;
        foreach ($inventoriesToDelete as $inventoryId) {
            try {
                \App\Models\InventoryOutlet::where('inventory_id', $inventoryId)->delete();
                \App\Models\Inventory::where('id', $inventoryId)->delete();
                $deletedCount++;
            } catch (\Exception $e) {
                $this->warn("Failed to delete inventory {$inventoryId}: " . $e->getMessage());
            }
        }

        $this->info("Deleted {$deletedCount} orphan inventories successfully.");
    }
}
