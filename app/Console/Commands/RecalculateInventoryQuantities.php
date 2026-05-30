<?php

namespace App\Console\Commands;

use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\Item;
use App\Models\Outlet;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RecalculateInventoryQuantities extends Command
{
    protected $signature = 'inventory:recalculate-quantities 
                            {--dry-run : Show what would be updated without actually updating}
                            {--inventory= : Recalculate for a specific inventory ID only}
                            {--item= : Recalculate for a specific item ID (includes all its variant inventories)}
                            {--fix-transactions : Also fix transaction stock_after values based on chronological order}';

    protected $description = 'Recalculate inventory quantities based on transaction history';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $specificInventoryId = $this->option('inventory');
        $specificItemId = $this->option('item');
        $fixTransactions = $this->option('fix-transactions');

        $this->info($dryRun ? '=== DRY RUN MODE (DETAILED AUDIT) ===' : '=== RECALCULATING INVENTORY QUANTITIES ===');
        $this->newLine();

        // Get inventories based on filters
        $query = Inventory::whereHas('transactions');

        if ($specificItemId) {
            // Find item and get all its inventory IDs
            $item = Item::find($specificItemId);

            if (!$item) {
                $this->error("Item with ID '{$specificItemId}' not found.");
                return self::FAILURE;
            }

            $this->info("=== ITEM DETAILS ===");
            $this->line("  Name: {$item->name}");
            $this->line("  ID: {$item->id}");
            $this->line("  Tracking Enabled: " . ($item->tracking_enabled ? 'Yes' : 'No'));
            $this->line("  Has Variants: " . ($item->variants_enabled ? 'Yes' : 'No'));
            $this->line("  Direct Inventory ID: " . ($item->inventory_id ?? 'None'));

            $inventoryIds = [];

            // Add direct inventory_id
            if ($item->inventory_id) {
                $inventoryIds[] = $item->inventory_id;
            }

            // Add variant inventory IDs
            if (!empty($item->variant_option_json)) {
                $variantInventoryIds = array_filter(
                    array_column($item->variant_option_json, 'inventory_id')
                );
                $inventoryIds = array_merge($inventoryIds, $variantInventoryIds);

                $this->line("  Variants:");
                foreach ($item->variant_option_json as $variant) {
                    $this->line("    - {$variant['name']}: inventory_id = " . ($variant['inventory_id'] ?? 'None'));
                }
            }

            if (empty($inventoryIds)) {
                $this->warn("No inventories found for this item.");
                return self::SUCCESS;
            }

            $this->newLine();
            $query->whereIn('id', $inventoryIds);
        } elseif ($specificInventoryId) {
            $query->where('id', $specificInventoryId);
        }

        $inventories = $query->with(['outlets', 'transactions' => function ($q) {
            $q->orderBy('performed_at')->orderBy('created_at');
        }])->get();

        if ($inventories->isEmpty()) {
            $this->info('No inventories with transactions found.');
            return self::SUCCESS;
        }

        $this->info("Found {$inventories->count()} inventories with transactions to process.");
        $this->newLine();

        $totalUpdated = 0;
        $totalIssuesFound = 0;

        foreach ($inventories as $inventory) {
            $this->info("══════════════════════════════════════════════════════════════");
            $this->info("INVENTORY: '{$inventory->name}'");
            $this->info("══════════════════════════════════════════════════════════════");
            $this->line("  ID: {$inventory->id}");
            $this->line("  Company ID: {$inventory->company_id}");
            $this->line("  Current Quantity (stored): {$inventory->current_quantity}");
            $this->line("  Is Enabled: " . ($inventory->is_enabled ? 'Yes' : 'No'));
            $this->newLine();

            // Group transactions by outlet
            $transactionsByOutlet = $inventory->transactions->groupBy('outlet_id');

            $outletQuantities = [];
            $issuesForInventory = [];

            foreach ($transactionsByOutlet as $outletId => $transactions) {
                if (!$outletId) {
                    $this->warn("  ⚠ Skipping {$transactions->count()} transactions with null outlet_id");
                    continue;
                }

                $outlet = Outlet::find($outletId);
                $outletName = $outlet?->name ?? 'Unknown';

                $this->info("  ┌─ OUTLET: {$outletName} (ID: {$outletId})");
                $this->line("  │  Total Transactions: {$transactions->count()}");

                // Get current pivot quantity
                $currentPivotQuantity = $inventory->outlets()
                    ->where('outlet_id', $outletId)
                    ->first()
                    ?->pivot
                    ?->current_quantity ?? 0;

                $this->line("  │  Current Pivot Quantity: {$currentPivotQuantity}");
                $this->line("  │");

                // Method 1: Get last transaction's stock_after
                $lastTransaction = $transactions->last();
                $quantityFromLastTransaction = $lastTransaction->stock_after ?? 0;

                // Detailed transaction audit in dry-run mode
                if ($dryRun) {
                    $this->line("  │  ┌─ TRANSACTION HISTORY (chronological):");
                    $runningQuantity = 0;
                    $transactionNumber = 0;

                    foreach ($transactions as $transaction) {
                        $transactionNumber++;
                        $expectedStockAfter = $runningQuantity + ($transaction->difference_quantity ?? 0);
                        $hasIssue = abs(($transaction->stock_after ?? 0) - $expectedStockAfter) > 0.001;

                        $icon = $hasIssue ? '⚠' : '✓';
                        $typeLabel = $transaction->type?->label ?? $transaction->type ?? 'Unknown';

                        $this->line("  │  │  {$icon} #{$transactionNumber} [{$typeLabel}] - {$transaction->reason}");
                        $this->line("  │  │    ID: {$transaction->id}");
                        $this->line("  │  │    Date: " . ($transaction->performed_at ?? $transaction->created_at));
                        $this->line("  │  │    Quantity (before): {$transaction->quantity}");
                        $this->line("  │  │    Counted/Input: {$transaction->counted_quantity}");
                        $this->line("  │  │    Difference: {$transaction->difference_quantity}");
                        $this->line("  │  │    Stock After (recorded): {$transaction->stock_after}");

                        if ($fixTransactions) {
                            $this->line("  │  │    Stock After (calculated): {$expectedStockAfter}");
                            if ($hasIssue) {
                                $this->error("  │  │    ⚠ MISMATCH! Recorded: {$transaction->stock_after}, Expected: {$expectedStockAfter}");
                                $issuesForInventory[] = [
                                    'type' => 'transaction_mismatch',
                                    'transaction_id' => $transaction->id,
                                    'outlet_id' => $outletId,
                                    'recorded_stock_after' => $transaction->stock_after,
                                    'expected_stock_after' => $expectedStockAfter,
                                ];
                            }
                        }

                        $this->line("  │  │");
                        $runningQuantity = $fixTransactions ? $expectedStockAfter : ($transaction->stock_after ?? $expectedStockAfter);
                    }

                    $this->line("  │  └─ END TRANSACTIONS");
                    $calculatedQuantity = $runningQuantity;
                } else {
                    // Non-dry-run: just calculate
                    $calculatedQuantity = 0;

                    if ($fixTransactions) {
                        $runningQuantity = 0;
                        foreach ($transactions as $transaction) {
                            $expectedStockAfter = $runningQuantity + ($transaction->difference_quantity ?? 0);

                            if (abs(($transaction->stock_after ?? 0) - $expectedStockAfter) > 0.001) {
                                $transaction->update(['stock_after' => $expectedStockAfter]);
                                $totalIssuesFound++;
                            }
                            $runningQuantity = $expectedStockAfter;
                        }
                        $calculatedQuantity = $runningQuantity;
                    } else {
                        $calculatedQuantity = $transactions->sum('difference_quantity') ?? 0;
                    }
                }

                $outletQuantities[$outletId] = [
                    'name' => $outletName,
                    'from_last_transaction' => $quantityFromLastTransaction,
                    'calculated' => $calculatedQuantity,
                    'current_pivot' => $currentPivotQuantity,
                    'transaction_count' => $transactions->count(),
                ];

                // Determine correct quantity
                $correctQuantity = $fixTransactions ? $calculatedQuantity : $quantityFromLastTransaction;

                $this->line("  │");
                $this->line("  │  SUMMARY:");
                $this->line("  │    Last Transaction stock_after: {$quantityFromLastTransaction}");
                $this->line("  │    Sum of difference_quantity: {$calculatedQuantity}");
                $this->line("  │    Current Pivot Quantity: {$currentPivotQuantity}");
                $this->line("  │    Correct Quantity (using " . ($fixTransactions ? 'calculated' : 'last transaction') . "): {$correctQuantity}");

                if (abs($currentPivotQuantity - $correctQuantity) > 0.001) {
                    $this->error("  │    ⚠ PIVOT MISMATCH! Has {$currentPivotQuantity}, should be {$correctQuantity}");
                    $issuesForInventory[] = [
                        'type' => 'pivot_mismatch',
                        'outlet_id' => $outletId,
                        'current' => $currentPivotQuantity,
                        'expected' => $correctQuantity,
                    ];

                    if (!$dryRun) {
                        $inventory->outlets()->updateExistingPivot($outletId, [
                            'current_quantity' => $correctQuantity,
                        ]);
                        $this->info("  │    ✓ Updated pivot quantity to {$correctQuantity}");
                        $totalUpdated++;
                    }
                } else {
                    $this->info("  │    ✓ Pivot quantity is correct");
                }

                $this->line("  └────────────────────────────────────────────────────────────");
                $this->newLine();
            }

            // Update inventory's total current_quantity
            if (!$dryRun) {
                $inventory->refresh();
            }

            $totalQuantity = 0;
            foreach ($outletQuantities as $data) {
                $correctQty = $fixTransactions ? $data['calculated'] : $data['from_last_transaction'];
                $totalQuantity += $dryRun ? $correctQty : $data['current_pivot'];
            }

            // In dry-run, calculate what the total SHOULD be
            if ($dryRun) {
                $expectedTotal = array_sum(array_map(
                    fn($d) => $fixTransactions ? $d['calculated'] : $d['from_last_transaction'],
                    $outletQuantities
                ));

                $this->line("  INVENTORY TOTAL:");
                $this->line("    Current stored: {$inventory->current_quantity}");
                $this->line("    Expected (sum of outlets): {$expectedTotal}");

                if (abs($inventory->current_quantity - $expectedTotal) > 0.001) {
                    $this->error("    ⚠ TOTAL MISMATCH!");
                } else {
                    $this->info("    ✓ Total is correct");
                }
            } else {
                $newTotal = $inventory->outlets()->sum('inventory_outlet.current_quantity');
                if (abs($inventory->current_quantity - $newTotal) > 0.001) {
                    $inventory->update(['current_quantity' => $newTotal]);
                    $this->info("  ✓ Updated inventory total to {$newTotal}");
                }
            }

            $totalIssuesFound += count(array_filter($issuesForInventory, fn($i) => $i['type'] === 'transaction_mismatch'));
            $this->newLine();
        }

        $this->newLine();
        $this->info("══════════════════════════════════════════════════════════════");
        if ($dryRun) {
            $this->info('=== DRY RUN COMPLETE ===');
            $this->info("Would update {$totalUpdated} outlet quantities");
            $this->info("Found {$totalIssuesFound} transaction stock_after issues");
            $this->newLine();
            $this->info('To apply fixes, run without --dry-run');
            if (!$fixTransactions) {
                $this->info('Add --fix-transactions to also correct transaction stock_after values');
            }
        } else {
            $this->info('=== RECALCULATION COMPLETE ===');
            $this->info("Updated {$totalUpdated} outlet quantities");
            if ($fixTransactions) {
                $this->info("Fixed {$totalIssuesFound} transaction stock_after values");
            }
        }

        return self::SUCCESS;
    }
}
