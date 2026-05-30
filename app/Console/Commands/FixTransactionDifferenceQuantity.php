<?php

namespace App\Console\Commands;

use App\Enums\TransactionTypeEnum;
use App\Models\InventoryTransaction;
use Illuminate\Console\Command;

class FixTransactionDifferenceQuantity extends Command
{
    protected $signature = 'inventory:fix-difference-quantity 
                            {--dry-run : Show what would be fixed without actually fixing}
                            {--inventory= : Fix for a specific inventory ID only}
                            {--item= : Fix for a specific item ID only}';

    protected $description = 'Fix incorrect difference_quantity signs for Stock Out transactions (POS bug)';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $specificInventoryId = $this->option('inventory');
        $specificItemId = $this->option('item');

        $this->info($dryRun ? '=== DRY RUN MODE ===' : '=== FIXING DIFFERENCE QUANTITY ===');
        $this->newLine();

        // Debug: Check what's in the database
        $stockOutValue = TransactionTypeEnum::Out()->value;
        $this->line("Looking for type = {$stockOutValue} (Stock Out) with positive difference_quantity");

        // Count all Stock Out transactions first
        $allStockOut = InventoryTransaction::where('type', $stockOutValue)->count();
        $this->line("Total Stock Out transactions in database: {$allStockOut}");

        // Count with positive difference_quantity
        $positiveStockOut = InventoryTransaction::where('type', $stockOutValue)
            ->where('difference_quantity', '>', 0)
            ->count();
        $this->line("Stock Out with positive difference_quantity: {$positiveStockOut}");

        // Count with negative difference_quantity (correct)
        $negativeStockOut = InventoryTransaction::where('type', $stockOutValue)
            ->where('difference_quantity', '<', 0)
            ->count();
        $this->line("Stock Out with negative difference_quantity: {$negativeStockOut}");

        $this->newLine();

        // Build query for transactions that need fixing
        // Stock Out transactions should have NEGATIVE difference_quantity
        // But POS bug stored them as POSITIVE
        $query = InventoryTransaction::where('type', $stockOutValue)
            ->where('difference_quantity', '>', 0); // Wrong: should be negative

        if ($specificInventoryId) {
            $query->where('inventory_id', $specificInventoryId);
        }

        if ($specificItemId) {
            // Get inventory IDs for this item
            $item = \App\Models\Item::find($specificItemId);
            if (!$item) {
                $this->error("Item with ID '{$specificItemId}' not found.");
                return self::FAILURE;
            }

            $inventoryIds = [];
            if ($item->inventory_id) {
                $inventoryIds[] = $item->inventory_id;
            }
            if (!empty($item->variant_option_json)) {
                $variantInventoryIds = array_filter(
                    array_column($item->variant_option_json, 'inventory_id')
                );
                $inventoryIds = array_merge($inventoryIds, $variantInventoryIds);
            }

            if (empty($inventoryIds)) {
                $this->warn("No inventories found for this item.");
                return self::SUCCESS;
            }

            $query->whereIn('inventory_id', $inventoryIds);
        }

        $transactions = $query->with('inventory')->get();

        if ($transactions->isEmpty()) {
            $this->info('No transactions with incorrect difference_quantity found.');
            $this->info('(Looking for Stock Out transactions with positive difference_quantity)');
            return self::SUCCESS;
        }

        $this->info("Found {$transactions->count()} Stock Out transactions with POSITIVE difference_quantity (should be negative)");
        $this->newLine();

        $fixed = 0;
        $byInventory = $transactions->groupBy('inventory_id');

        foreach ($byInventory as $inventoryId => $inventoryTransactions) {
            $inventoryName = $inventoryTransactions->first()->inventory?->name ?? 'Unknown';
            $this->info("Inventory: {$inventoryName} (ID: {$inventoryId})");
            $this->line("  Transactions to fix: {$inventoryTransactions->count()}");

            if ($dryRun) {
                $this->line("  Sample transactions:");
                foreach ($inventoryTransactions->take(3) as $tx) {
                    $this->line("    - ID: {$tx->id}");
                    $this->line("      Current difference_quantity: {$tx->difference_quantity}");
                    $this->line("      Will change to: " . (-$tx->difference_quantity));
                }
                if ($inventoryTransactions->count() > 3) {
                    $this->line("    ... and " . ($inventoryTransactions->count() - 3) . " more");
                }
            } else {
                foreach ($inventoryTransactions as $tx) {
                    $tx->update([
                        'difference_quantity' => -abs($tx->difference_quantity)
                    ]);
                    $fixed++;
                }
                $this->info("  ✓ Fixed {$inventoryTransactions->count()} transactions");
            }

            $this->newLine();
        }

        $this->newLine();
        $this->info("══════════════════════════════════════════════════════════════");
        if ($dryRun) {
            $this->info('=== DRY RUN COMPLETE ===');
            $this->info("Would fix {$transactions->count()} transactions");
            $this->newLine();
            $this->info('To apply fixes, run without --dry-run');
            $this->newLine();
            $this->warn('After fixing, run: php artisan inventory:recalculate-quantities --fix-transactions');
        } else {
            $this->info('=== FIX COMPLETE ===');
            $this->info("Fixed {$fixed} transactions");
            $this->newLine();
            $this->info('Now run: php artisan inventory:recalculate-quantities --fix-transactions');
            $this->info('to recalculate the correct stock quantities.');
        }

        return self::SUCCESS;
    }
}
