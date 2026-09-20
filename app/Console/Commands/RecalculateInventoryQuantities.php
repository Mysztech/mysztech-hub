<?php

namespace App\Console\Commands;

use App\Console\Concerns\ScopesToCompany;
use App\Enums\TransactionTypeEnum;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\Item;
use App\Models\Outlet;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class RecalculateInventoryQuantities extends Command
{
    use ScopesToCompany;

    protected $signature = 'inventory:recalculate-quantities
                            {--dry-run : Show what would be updated without actually updating}
                            {--inventory= : Recalculate for a specific inventory ID only}
                            {--item= : Recalculate for a specific item ID (includes all its variant inventories)}
                            {--fix-transactions : Also fix transaction stock_after values based on chronological order}
                            {--start-id= : Resume processing from inventories with ID greater than this (for batching large runs)}
                            {--limit=1000 : Maximum number of inventories to process in this run (0 = no limit)}
                            {--company= : Limit to a single company ID}';

    protected $description = 'Recalculate inventory quantities based on transaction history';

    protected $logPath;

    protected $logBuffer = [];

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $specificInventoryId = $this->option('inventory');
        $specificItemId = $this->option('item');
        $fixTransactions = $this->option('fix-transactions');
        $startId = $this->option('start-id');
        $limit = (int) $this->option('limit');
        if ($limit <= 0) {
            $limit = null;
        }

        // Setup log file path (uses Storage facade for cloud compatibility)
        $this->logPath = 'logs/inventory-recalculate-'.now()->format('Y-m-d_His').'.log';

        $this->info($dryRun ? '=== DRY RUN MODE ===' : '=== RECALCULATING INVENTORY QUANTITIES ===');
        $this->info("Detailed log: {$this->logPath}");
        $this->newLine();

        $this->log('=== INVENTORY RECALCULATION LOG ===');
        $this->log('Started: '.now()->toDateTimeString());
        $this->log('Mode: '.($dryRun ? 'Dry Run' : 'Live'));
        $this->log('Fix Transactions: '.($fixTransactions ? 'Yes' : 'No'));
        $this->log('Start ID: '.($startId ?? '(none)'));
        $this->log('Limit: '.($limit ?? '(none)'));
        $this->log('');

        // Get inventories based on filters
        $query = Inventory::whereHas('transactions');

        // Inventories (and the transactions loaded per inventory below) belong to one company.
        if ($companyId = $this->companyId()) {
            $query->where('company_id', $companyId);
            $this->log("Company: {$companyId}");
        }

        if ($specificItemId) {
            $item = Item::find($specificItemId);

            if (! $item) {
                $this->error("Item with ID '{$specificItemId}' not found.");

                return self::FAILURE;
            }

            $this->info("Item: {$item->name}");
            $this->log('=== ITEM DETAILS ===');
            $this->log("Name: {$item->name}");
            $this->log("ID: {$item->id}");

            $inventoryIds = [];

            if ($item->inventory_id) {
                $inventoryIds[] = $item->inventory_id;
            }

            if (! empty($item->variant_option_json)) {
                $variantInventoryIds = array_filter(
                    array_column($item->variant_option_json, 'inventory_id')
                );
                $inventoryIds = array_merge($inventoryIds, $variantInventoryIds);
            }

            if (empty($inventoryIds)) {
                $this->warn('No inventories found for this item.');

                return self::SUCCESS;
            }

            $query->whereIn('id', $inventoryIds);
        } elseif ($specificInventoryId) {
            $query->where('id', $specificInventoryId);
        }

        // Since inventories use ULIDs (lexicographically sortable by creation time),
        // ordering by id and filtering on it gives a stable, resumable batch window
        // so large datasets can be processed across multiple runs without timing out.
        // Without --start-id (the default daily run), order newest-first so a limited
        // run recalculates the most recently active inventories.
        if ($startId) {
            $query->where('id', '>', $startId);
            $query->orderBy('id', 'asc');
        } else {
            $query->orderBy('id', 'desc');
        }

        if ($limit) {
            $query->limit($limit);
        }

        $inventories = $query->with(['outlets'])->get();

        if ($inventories->isEmpty()) {
            $this->info('No inventories with transactions found.');

            return self::SUCCESS;
        }

        $this->info("Processing {$inventories->count()} inventories...");
        $this->newLine();

        $totalUpdated = 0;
        $totalIssuesFound = 0;
        $bar = $this->output->createProgressBar($inventories->count());
        $bar->start();

        foreach ($inventories as $inventory) {
            $this->log('');
            $this->log('══════════════════════════════════════════════════════════════');
            $this->log("INVENTORY: '{$inventory->name}' (ID: {$inventory->id})");
            $this->log('══════════════════════════════════════════════════════════════');

            // Load transactions for this inventory only (memory efficient).
            // performed_at/created_at only have second precision, so id (a ULID, in creation order
            // on the device) is the final tie-break. It matches InventoryOutletObserver and the
            // transactions list, so rows stamped in the same second get a stable, agreed order.
            $transactions = InventoryTransaction::where('inventory_id', $inventory->id)
                ->orderBy('performed_at')
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            $transactionsByOutlet = $transactions->groupBy('outlet_id');
            $outletQuantities = [];

            foreach ($transactionsByOutlet as $outletId => $outletTransactions) {
                if (! $outletId) {
                    $this->log("  ⚠ Skipping {$outletTransactions->count()} transactions with null outlet_id");

                    continue;
                }

                $outlet = Outlet::find($outletId);
                $outletName = $outlet?->name ?? 'Unknown';

                $this->log('');
                $this->log("  OUTLET: {$outletName} (ID: {$outletId})");
                $this->log("  Transactions: {$outletTransactions->count()}");

                $currentPivotQuantity = $inventory->outlets()
                    ->where('outlet_id', $outletId)
                    ->first()
                    ?->pivot
                    ?->current_quantity ?? 0;

                $runningQuantity = 0;
                $transactionIssues = 0;

                // Process transactions
                foreach ($outletTransactions as $idx => $transaction) {
                    $expectedQuantityBefore = $runningQuantity;

                    // Get type value (handle both enum and raw value)
                    $type = $transaction->type;
                    $typeValue = $type instanceof TransactionTypeEnum ? $type->value : $type;

                    // For Adjustment: stock_after = counted_quantity, difference = counted - before
                    // For Stock In: difference_quantity = +counted_quantity, stock_after = before + counted
                    // For Stock Out: difference_quantity = -counted_quantity, stock_after = before - counted
                    $countedQty = (float) ($transaction->counted_quantity ?? 0);

                    if ($typeValue == TransactionTypeEnum::Adjustment()->value) {
                        $expectedStockAfter = $countedQty;
                        $expectedDifferenceQty = $countedQty - $expectedQuantityBefore;
                    } elseif ($typeValue == TransactionTypeEnum::In()->value) {
                        // Stock In: difference = +counted_quantity
                        $expectedDifferenceQty = $countedQty > 0 ? $countedQty : abs((float) ($transaction->difference_quantity ?? 0));
                        $expectedStockAfter = $runningQuantity + $expectedDifferenceQty;
                    } elseif ($typeValue == TransactionTypeEnum::Out()->value) {
                        // Stock Out: difference = -counted_quantity
                        $expectedDifferenceQty = $countedQty > 0 ? -$countedQty : -abs((float) ($transaction->difference_quantity ?? 0));
                        $expectedStockAfter = $runningQuantity + $expectedDifferenceQty;
                    } else {
                        // Unknown type: use existing values
                        $expectedDifferenceQty = $transaction->difference_quantity ?? 0;
                        $expectedStockAfter = $runningQuantity + $expectedDifferenceQty;
                    }

                    $differenceWrong = abs(($transaction->difference_quantity ?? 0) - $expectedDifferenceQty) > 0.001;

                    $quantityBeforeWrong = abs(($transaction->quantity ?? 0) - $expectedQuantityBefore) > 0.001;
                    $stockAfterWrong = abs(($transaction->stock_after ?? 0) - $expectedStockAfter) > 0.001;
                    $hasIssue = $quantityBeforeWrong || $stockAfterWrong || $differenceWrong;

                    $typeLabel = $transaction->type?->label ?? $transaction->type ?? 'Unknown';

                    // Calculate expected total_cost
                    $unitCost = (float) ($transaction->unit_cost ?? 0);
                    $expectedTotalCost = $unitCost * abs((float) $expectedDifferenceQty);
                    $totalCostWrong = abs(($transaction->total_cost ?? 0) - $expectedTotalCost) > 0.001;
                    $hasIssue = $hasIssue || $totalCostWrong;

                    // Log transaction details
                    $logLine = "    #{$idx} [{$typeLabel}] diff:{$transaction->difference_quantity}";
                    $logLine .= " qty_before:{$transaction->quantity}";
                    $logLine .= " stock_after:{$transaction->stock_after}";
                    $logLine .= " total_cost:{$transaction->total_cost}";
                    $logLine .= " counted:{$transaction->counted_quantity}";
                    if ($hasIssue) {
                        $logLine .= ' ⚠';
                        if ($quantityBeforeWrong) {
                            $logLine .= " qty_before_expected:{$expectedQuantityBefore}";
                        }
                        if ($differenceWrong) {
                            $logLine .= " diff_expected:{$expectedDifferenceQty}";
                        }
                        if ($stockAfterWrong) {
                            $logLine .= " stock_after_expected:{$expectedStockAfter}";
                        }
                        if ($totalCostWrong) {
                            $logLine .= " total_cost_expected:{$expectedTotalCost}";
                        }
                    }
                    $this->log($logLine);

                    if ($hasIssue && $fixTransactions) {
                        $transactionIssues++;
                        if (! $dryRun) {
                            $updateData = [
                                'quantity' => $expectedQuantityBefore,
                                'stock_after' => $expectedStockAfter,
                                'difference_quantity' => $expectedDifferenceQty,
                            ];
                            // Recalculate total_cost based on corrected difference_quantity
                            $unitCost = (float) ($transaction->unit_cost ?? 0);
                            $finalDifferenceQty = $updateData['difference_quantity'] ?? $transaction->difference_quantity ?? 0;
                            $updateData['total_cost'] = $unitCost * abs((float) $finalDifferenceQty);

                            $transaction->update($updateData);
                        }
                    }

                    $runningQuantity = $expectedStockAfter;
                }

                $calculatedQuantity = $runningQuantity;
                $lastTransaction = $outletTransactions->last();
                $quantityFromLastTransaction = $lastTransaction->stock_after ?? 0;

                $correctQuantity = $fixTransactions ? $calculatedQuantity : $quantityFromLastTransaction;

                $this->log("  Summary: pivot={$currentPivotQuantity}, calculated={$calculatedQuantity}, last_tx={$quantityFromLastTransaction}");

                $outletQuantities[$outletId] = $correctQuantity;

                if (abs($currentPivotQuantity - $correctQuantity) > 0.001) {
                    $this->log("  ⚠ PIVOT MISMATCH: has {$currentPivotQuantity}, should be {$correctQuantity}");

                    if (! $dryRun) {
                        $inventory->outlets()->updateExistingPivot($outletId, [
                            'current_quantity' => $correctQuantity,
                        ]);
                        $this->log("  ✓ Updated pivot to {$correctQuantity}");
                    }
                    $totalUpdated++;
                }

                $totalIssuesFound += $transactionIssues;
            }

            // Update inventory total
            if (! $dryRun) {
                $newTotal = $inventory->outlets()->sum('inventory_outlet.current_quantity');
                if (abs($inventory->current_quantity - $newTotal) > 0.001) {
                    $inventory->update(['current_quantity' => $newTotal]);
                    $this->log("  ✓ Updated inventory total to {$newTotal}");
                }
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $lastProcessedId = $inventories->last()->id;
        $hasMore = $limit && $inventories->count() >= $limit;

        // Summary
        $this->log('');
        $this->log('══════════════════════════════════════════════════════════════');
        $this->log('COMPLETE');
        $this->log("Outlet quantities updated: {$totalUpdated}");
        $this->log('Transaction issues '.($dryRun ? 'found' : 'fixed').": {$totalIssuesFound}");
        $this->log("Last processed inventory ID: {$lastProcessedId}");
        $this->log('Finished: '.now()->toDateTimeString());

        if ($dryRun) {
            $this->info('DRY RUN COMPLETE');
            $this->line("  Would update {$totalUpdated} outlet quantities");
            $this->line("  Found {$totalIssuesFound} transaction issues");
            $this->line('  Run without --dry-run to apply changes');
        } else {
            $this->info('RECALCULATION COMPLETE');
            $this->line("  Updated {$totalUpdated} outlet quantities");
            $this->line("  Fixed {$totalIssuesFound} transaction issues");
        }

        if ($limit) {
            $this->newLine();
            $this->line("  Processed {$inventories->count()} inventories, last ID: {$lastProcessedId}");
            if ($hasMore && $startId) {
                $this->warn('  More inventories may remain. Resume with:');
                $this->line("    --start-id={$lastProcessedId} --limit={$limit}");
            } elseif (! $hasMore) {
                $this->info('  Reached the end of the matching inventories.');
            }
        }

        $this->newLine();
        $this->info("Full log: {$this->logPath}");

        // Flush remaining log buffer
        $this->flushLogBuffer();

        return self::SUCCESS;
    }

    /**
     * Buffer a log line. Flushes every 100 lines for efficiency.
     */
    protected function log(string $message): void
    {
        $this->logBuffer[] = $message;

        // Flush every 100 lines to reduce I/O operations
        if (count($this->logBuffer) >= 100) {
            $this->flushLogBuffer();
        }
    }

    /**
     * Flush the log buffer to storage.
     */
    protected function flushLogBuffer(): void
    {
        if (empty($this->logBuffer)) {
            return;
        }

        $content = implode(PHP_EOL, $this->logBuffer).PHP_EOL;
        Storage::append($this->logPath, $content);
        $this->logBuffer = [];
    }
}
