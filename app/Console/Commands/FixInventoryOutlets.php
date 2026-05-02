<?php

namespace App\Console\Commands;

use App\Models\Inventory;
use App\Models\Item;
use Illuminate\Console\Command;

class FixInventoryOutlets extends Command
{
    protected $signature = 'inventory:fix-outlets 
                            {--dry-run : Show what would be fixed without making changes}
                            {--company= : Fix only for a specific company ID}';

    protected $description = 'Fix inventory outlets to match their associated item outlets';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $companyId = $this->option('company');

        if ($dryRun) {
            $this->info('Running in dry-run mode. No changes will be made.');
        }

        $this->info('Scanning items with tracking enabled...');

        $query = Item::where('tracking_enabled', true);

        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        $items = $query->with(['outlets', 'inventory'])->get();

        $fixedCount = 0;
        $skippedCount = 0;

        $this->withProgressBar($items, function (Item $item) use ($dryRun, &$fixedCount, &$skippedCount) {
            $itemOutletIds = $item->outlets()->pluck('outlets.id')->sort()->values()->toArray();

            if (empty($itemOutletIds)) {
                $skippedCount++;
                return;
            }

            $inventoriesToFix = $this->getInventoriesForItem($item);

            foreach ($inventoriesToFix as $inventory) {
                $inventoryOutletIds = $inventory->outlets()->pluck('outlets.id')->sort()->values()->toArray();

                if ($itemOutletIds !== $inventoryOutletIds) {
                    if (!$dryRun) {
                        $inventory->outlets()->sync($itemOutletIds);
                    }

                    $this->newLine();
                    $this->line(sprintf(
                        '  <comment>%s</comment> Inventory #%d "%s": [%s] -> [%s]',
                        $dryRun ? '[DRY-RUN]' : '[FIXED]',
                        $inventory->id,
                        $inventory->name,
                        implode(',', $inventoryOutletIds),
                        implode(',', $itemOutletIds)
                    ));

                    $fixedCount++;
                } else {
                    $skippedCount++;
                }
            }
        });

        $this->newLine(2);
        $this->info(sprintf(
            'Done! %s %d inventories. Skipped %d (already correct or no outlets).',
            $dryRun ? 'Would fix' : 'Fixed',
            $fixedCount,
            $skippedCount
        ));

        return self::SUCCESS;
    }

    /**
     * Get all inventories associated with an item (both simple and variant).
     */
    protected function getInventoriesForItem(Item $item): array
    {
        $inventories = [];

        // Simple item inventory
        if ($item->inventory_id) {
            $inventory = Inventory::find($item->inventory_id);
            if ($inventory) {
                $inventories[] = $inventory;
            }
        }

        // Variant inventories
        if (!empty($item->variant_option_json)) {
            $variantInventoryIds = array_filter(
                array_column($item->variant_option_json, 'inventory_id')
            );

            if (!empty($variantInventoryIds)) {
                $variantInventories = Inventory::whereIn('id', $variantInventoryIds)->get();
                $inventories = array_merge($inventories, $variantInventories->all());
            }
        }

        return $inventories;
    }
}
