<?php

namespace App\Console\Commands;

use App\Models\InventoryOutlet;
use App\Models\InventoryTransaction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncInventoryQuantities extends Command
{
    protected $signature = 'inventory:sync-quantities {--dry-run : Show what would be updated without actually updating}';

    protected $description = 'Sync inventory_outlet current_quantity with latest stock_after from inventory_transactions';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        $this->info('Syncing inventory outlet quantities with transaction records...');
        $this->newLine();

        // Get all inventory outlets
        $inventoryOutlets = InventoryOutlet::with(['inventory', 'outlet'])->get();

        if ($inventoryOutlets->isEmpty()) {
            $this->info('No inventory outlet records found.');
            return self::SUCCESS;
        }

        $this->info("Found {$inventoryOutlets->count()} inventory outlet records to process");
        $this->newLine();

        $totalProcessed = 0;
        $totalUpdated = 0;
        $totalMatched = 0;
        $totalNoTransactions = 0;
        $discrepancies = [];

        foreach ($inventoryOutlets as $inventoryOutlet) {
            $totalProcessed++;

            // Get the latest transaction for this inventory and outlet
            $latestTransaction = InventoryTransaction::where('inventory_id', $inventoryOutlet->inventory_id)
                ->where('outlet_id', $inventoryOutlet->outlet_id)
                ->orderBy('performed_at', 'desc')
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->first();

            $inventoryName = $inventoryOutlet->inventory->name ?? 'Unknown';
            $outletName = $inventoryOutlet->outlet->name ?? 'Unknown';
            $currentQuantity = (float) $inventoryOutlet->current_quantity;

            if (!$latestTransaction) {
                $totalNoTransactions++;
                $this->line("⚠ No transactions found for: {$inventoryName} @ {$outletName}");
                $this->line("  Current quantity: {$currentQuantity}");
                $this->newLine();
                continue;
            }

            $latestStockAfter = (float) $latestTransaction->stock_after;

            // Compare current_quantity with stock_after
            if ($currentQuantity == $latestStockAfter) {
                $totalMatched++;
                $this->line("✓ Already in sync: {$inventoryName} @ {$outletName}");
                $this->line("  Quantity: {$currentQuantity}");
            } else {
                $totalUpdated++;
                $difference = $latestStockAfter - $currentQuantity;

                $discrepancies[] = [
                    'inventory_outlet_id' => $inventoryOutlet->id,
                    'inventory_name' => $inventoryName,
                    'outlet_name' => $outletName,
                    'current_quantity' => $currentQuantity,
                    'latest_stock_after' => $latestStockAfter,
                    'difference' => $difference,
                    'last_transaction_date' => $latestTransaction->performed_at?->format('Y-m-d H:i:s') ?? $latestTransaction->created_at->format('Y-m-d H:i:s'),
                ];

                $this->line("✗ Discrepancy found: {$inventoryName} @ {$outletName}");
                $this->line("  Current quantity: {$currentQuantity}");
                $this->line("  Latest stock_after: {$latestStockAfter}");
                $this->line("  Difference: " . ($difference > 0 ? '+' : '') . "{$difference}");
                $this->line("  Last transaction: {$discrepancies[count($discrepancies) - 1]['last_transaction_date']}");

                if (!$dryRun) {
                    // Update the current_quantity using direct query since this is a composite key table
                    DB::table('inventory_outlet')
                        ->where('inventory_id', $inventoryOutlet->inventory_id)
                        ->where('outlet_id', $inventoryOutlet->outlet_id)
                        ->update([
                            'current_quantity' => $latestStockAfter,
                            'updated_at' => now(),
                        ]);
                    $this->info("  → Updated to {$latestStockAfter}");
                } else {
                    $this->comment("  [DRY RUN] Would update to {$latestStockAfter}");
                }
            }
            $this->newLine();
        }

        // Summary
        $this->line('═══════════════════════════════════════════════════════');
        if ($dryRun) {
            $this->info('DRY RUN SUMMARY');
        } else {
            $this->info('SYNC COMPLETE');
        }
        $this->line('═══════════════════════════════════════════════════════');
        $this->line("Total inventory outlets processed: {$totalProcessed}");
        $this->line("Already in sync: {$totalMatched}");
        $this->line("Records with discrepancies: {$totalUpdated}");
        $this->line("Records with no transactions: {$totalNoTransactions}");
        $this->newLine();

        if (!empty($discrepancies)) {
            $this->info('DISCREPANCY DETAILS:');
            $this->table(
                ['Inventory', 'Outlet', 'Current', 'Should Be', 'Difference', 'Last Transaction'],
                array_map(function ($item) {
                    return [
                        $item['inventory_name'],
                        $item['outlet_name'],
                        $item['current_quantity'],
                        $item['latest_stock_after'],
                        ($item['difference'] > 0 ? '+' : '') . $item['difference'],
                        $item['last_transaction_date'],
                    ];
                }, $discrepancies)
            );
            $this->newLine();
        }

        if ($dryRun && $totalUpdated > 0) {
            $this->comment('Run without --dry-run to apply these changes');
        }

        return self::SUCCESS;
    }
}
