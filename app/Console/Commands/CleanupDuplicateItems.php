<?php

namespace App\Console\Commands;

use App\Models\Item;
use App\Models\PageItem;
use App\Models\ReceiptItem;
use App\Models\SaleItem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanupDuplicateItems extends Command
{
    protected $signature = 'items:cleanup-duplicates
        {company_id : The company ID to clean duplicate items for}
        {--dry-run : Show what would be merged/deleted without making changes}';

    protected $description = 'Merge and remove duplicate items (exact same name) within a company, keeping the item with the most usage history';

    public function handle(): int
    {
        $companyId = $this->argument('company_id');
        $dryRun = (bool) $this->option('dry-run');

        $items = Item::whereHas('category', fn ($q) => $q->where('company_id', $companyId))
            ->withCount(['receiptItems', 'saleItems'])
            ->orderBy('created_at')
            ->get();

        if ($items->isEmpty()) {
            $this->info("No items found for company ID: {$companyId}");

            return self::SUCCESS;
        }

        $duplicateGroups = $items->groupBy('name')->filter(fn ($group) => $group->count() > 1);

        if ($duplicateGroups->isEmpty()) {
            $this->info('No duplicate item names found.');

            return self::SUCCESS;
        }

        $this->info("Found {$duplicateGroups->count()} duplicate name group(s) for company ID: {$companyId}");
        $this->newLine();

        $totalMerged = 0;
        $totalSkipped = 0;

        foreach ($duplicateGroups as $name => $group) {
            $this->info("=== '{$name}' ({$group->count()} items) ===");

            // Keep the item with the most usage (receipt/sale history), tie-broken by oldest first.
            $sorted = $group->sortByDesc(fn (Item $item) => $item->receipt_items_count + $item->sale_items_count)
                ->values();
            $keeper = $sorted->first();
            $duplicates = $sorted->slice(1);

            $this->line("  Keeping: ID {$keeper->id} (receipts: {$keeper->receipt_items_count}, sales: {$keeper->sale_items_count}, created: {$keeper->created_at})");

            foreach ($duplicates as $duplicate) {
                if ($duplicate->variants_enabled || $keeper->variants_enabled) {
                    $this->warn("  SKIPPED ID {$duplicate->id}: has variants enabled, requires manual review");
                    $totalSkipped++;

                    continue;
                }

                $this->line("  Merging & removing: ID {$duplicate->id} (receipts: {$duplicate->receipt_items_count}, sales: {$duplicate->sale_items_count}, created: {$duplicate->created_at})");

                if ($dryRun) {
                    $this->line('    [DRY RUN] Would reassign receipt items, sale items, outlets, modifiers, taxes, discounts to keeper');
                    if ($duplicate->inventory_id) {
                        $this->line("    [DRY RUN] Would delete duplicate's inventory ID {$duplicate->inventory_id} and its transactions");
                    }
                    $this->line("    [DRY RUN] Would delete item ID {$duplicate->id}");
                } else {
                    DB::transaction(function () use ($keeper, $duplicate) {
                        $this->mergeDuplicateIntoKeeper($keeper, $duplicate);
                    });
                    $this->line("    ✓ Merged and deleted item ID: {$duplicate->id}");
                }

                $totalMerged++;
            }

            $this->newLine();
        }

        $this->newLine();
        if ($dryRun) {
            $this->info('=== DRY RUN COMPLETE ===');
            $this->info("Total duplicate items that would be merged/deleted: {$totalMerged}");
            $this->info("Total duplicate items skipped (manual review needed): {$totalSkipped}");
            $this->info('Run without --dry-run to actually apply the changes');
        } else {
            $this->info('=== CLEANUP COMPLETE ===');
            $this->info("Total duplicate items merged/deleted: {$totalMerged}");
            $this->info("Total duplicate items skipped (manual review needed): {$totalSkipped}");
        }

        return self::SUCCESS;
    }

    /**
     * Move all relations from the duplicate item to the keeper, then delete the duplicate.
     */
    private function mergeDuplicateIntoKeeper(Item $keeper, Item $duplicate): void
    {
        ReceiptItem::where('item_id', $duplicate->id)->update(['item_id' => $keeper->id]);
        SaleItem::where('item_id', $duplicate->id)->update(['item_id' => $keeper->id]);

        $keeper->outlets()->syncWithoutDetaching(
            $duplicate->outlets()->pluck('outlets.id')->all()
        );

        $keeper->taxes()->syncWithoutDetaching(
            $duplicate->taxes()->pluck('taxes.id')->all()
        );

        $keeper->discounts()->syncWithoutDetaching(
            $duplicate->discounts()->pluck('discounts.id')->all()
        );

        $keeper->modifiers()->syncWithoutDetaching(
            $duplicate->modifiers()->get()->mapWithKeys(fn ($modifier) => [
                $modifier->id => ['required_num' => $modifier->pivot->required_num],
            ])->all()
        );

        $duplicatePageItem = PageItem::where('page_itemable_id', $duplicate->id)
            ->where('page_itemable_type', Item::class)
            ->first();

        if ($duplicatePageItem) {
            $keeperHasPageItem = PageItem::where('page_itemable_id', $keeper->id)
                ->where('page_itemable_type', Item::class)
                ->exists();

            if ($keeperHasPageItem) {
                $duplicatePageItem->delete();
            } else {
                $duplicatePageItem->update(['page_itemable_id' => $keeper->id]);
            }
        }

        if ($duplicate->inventory_id) {
            $inventory = $duplicate->inventory;
            if ($inventory) {
                $inventory->transactions()->delete();
                $inventory->outlets()->detach();
                $inventory->delete();
            }
        }

        $duplicate->outlets()->detach();
        $duplicate->taxes()->detach();
        $duplicate->discounts()->detach();
        $duplicate->modifiers()->detach();

        $duplicate->delete();
    }
}
