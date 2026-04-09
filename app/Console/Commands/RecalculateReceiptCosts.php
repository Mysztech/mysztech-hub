<?php

namespace App\Console\Commands;

use App\Models\Receipt;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RecalculateReceiptCosts extends Command
{
    protected $signature = 'receipts:recalculate-costs {--dry-run : Show what would be updated without actually updating}';

    protected $description = 'Recalculate receipt cost field by summing up costs from all receipt items';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->warn('DRY RUN MODE - No changes will be made to the database');
            $this->newLine();
        }

        $this->info('Recalculating receipt costs from receipt items...');
        $this->newLine();

        // Get total count for progress bar
        $totalCount = Receipt::count();

        if ($totalCount === 0) {
            $this->info('No receipts found.');
            return self::SUCCESS;
        }

        $this->info("Found {$totalCount} receipts to process");
        $this->newLine();

        $totalProcessed = 0;
        $totalUpdated = 0;
        $totalMatched = 0;
        $totalNoItems = 0;
        $discrepancies = [];

        $progressBar = $this->output->createProgressBar($totalCount);
        $progressBar->start();

        // Process receipts in chunks to avoid memory issues
        Receipt::with('receiptItems')->chunk(500, function ($receipts) use (
            &$totalProcessed,
            &$totalUpdated,
            &$totalMatched,
            &$totalNoItems,
            &$discrepancies,
            $progressBar,
            $dryRun
        ) {
            foreach ($receipts as $receipt) {
                $totalProcessed++;

                // Calculate total cost from receipt items (cost * quantity)
                $calculatedCost = $receipt->receiptItems->sum(function ($item) {
                    return ($item->cost ?? 0) * ($item->quantity ?? 0);
                });

                // Round to 2 decimal places for comparison
                $calculatedCost = round($calculatedCost, 2);
                $currentCost = round($receipt->cost ?? 0, 2);

                if ($receipt->receiptItems->isEmpty()) {
                    $totalNoItems++;
                } elseif ($currentCost == $calculatedCost) {
                    $totalMatched++;
                } else {
                    $totalUpdated++;
                    $difference = $calculatedCost - $currentCost;

                    $discrepancies[] = [
                        'receipt_id' => $receipt->id,
                        'show_uuid' => $receipt->show_uuid ?? 'N/A',
                        'current_cost' => $currentCost,
                        'calculated_cost' => $calculatedCost,
                        'difference' => $difference,
                        'items_count' => $receipt->receiptItems->count(),
                        'created_at' => $receipt->created_at->format('Y-m-d H:i:s'),
                    ];

                    // Update the receipt cost if not in dry-run mode
                    if (!$dryRun) {
                        $receipt->update(['cost' => $calculatedCost]);
                    }
                }

                $progressBar->advance();
            }
        });

        $progressBar->finish();
        $this->newLine(2);

        // Display summary
        $this->info('Summary:');
        $this->line("Total receipts processed: {$totalProcessed}");
        $this->line("Receipts already correct: {$totalMatched}");
        $this->line("Receipts " . ($dryRun ? "that would be " : "") . "updated: {$totalUpdated}");
        $this->line("Receipts with no items: {$totalNoItems}");
        $this->newLine();

        // Display discrepancies if any
        if (!empty($discrepancies)) {
            $this->info('Receipts with cost discrepancies:');
            $this->newLine();

            // Show top 20 discrepancies
            $displayCount = min(20, count($discrepancies));
            for ($i = 0; $i < $displayCount; $i++) {
                $disc = $discrepancies[$i];
                $this->line("Receipt: {$disc['show_uuid']} ({$disc['receipt_id']})");
                $this->line("  Created: {$disc['created_at']}");
                $this->line("  Items: {$disc['items_count']}");
                $this->line("  Current cost: " . number_format($disc['current_cost'], 2));
                $this->line("  Calculated cost: " . number_format($disc['calculated_cost'], 2));
                $this->line("  Difference: " . number_format($disc['difference'], 2));
                $this->newLine();
            }

            if (count($discrepancies) > 20) {
                $remaining = count($discrepancies) - 20;
                $this->line("... and {$remaining} more discrepancies");
                $this->newLine();
            }
        }

        if ($dryRun && $totalUpdated > 0) {
            $this->warn("Run without --dry-run to apply these changes");
        } elseif (!$dryRun && $totalUpdated > 0) {
            $this->info("Successfully updated {$totalUpdated} receipts");
        }

        return self::SUCCESS;
    }
}
