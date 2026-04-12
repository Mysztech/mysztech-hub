<?php

namespace App\Console\Commands;

use App\Models\Receipt;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RecalculateReceiptCosts extends Command
{
    protected $signature = 'receipts:recalculate-costs {--dry-run : Show what would be updated without actually updating}';

    protected $description = 'Recalculate receipt items gross_amount and all receipt financial fields (gross_sale, cost, gross_profit, net_sale, total_collected)';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->warn('DRY RUN MODE - No changes will be made to the database');
            $this->newLine();
        }

        $this->info('Recalculating receipt items gross_amount and receipt financial fields...');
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
        $totalItemsUpdated = 0;
        $totalSkipped = 0;
        $discrepancies = [];
        $errors = [];

        $progressBar = $this->output->createProgressBar($totalCount);
        $progressBar->start();

        // Process receipts in chunks to avoid memory issues
        Receipt::with('receiptItems')->orderBy('created_at', 'desc')->chunk(500, function ($receipts) use (
            &$totalProcessed,
            &$totalUpdated,
            &$totalMatched,
            &$totalNoItems,
            &$totalItemsUpdated,
            &$totalSkipped,
            &$discrepancies,
            &$errors,
            $progressBar,
            $dryRun
        ) {
            foreach ($receipts as $receipt) {
                $totalProcessed++;

                // First, update gross_amount and net_sale for each receipt item if needed
                foreach ($receipt->receiptItems as $item) {
                    $calculatedGrossAmount = round(($item->price ?? 0) * ($item->quantity ?? 0), 2);
                    $currentGrossAmount = round($item->gross_amount ?? 0, 2);

                    $calculatedNetSale = round($calculatedGrossAmount - ($item->total_discount ?? 0), 2);
                    $currentNetSale = round($item->net_sale ?? 0, 2);

                    if ($calculatedGrossAmount != $currentGrossAmount || $calculatedNetSale != $currentNetSale) {
                        $totalItemsUpdated++;
                        if (!$dryRun) {
                            $item->update([
                                'gross_amount' => $calculatedGrossAmount,
                                'net_sale' => $calculatedNetSale,
                            ]);
                        }
                    }
                }

                // 1. Gross Sales = Base Price × Quantity of all receipt items (sum of gross_amount)
                $calculatedGrossSale = $receipt->receiptItems->sum(function ($item) {
                    return round(($item->price ?? 0) * ($item->quantity ?? 0), 2);
                });

                // 2. Calculate total cost from receipt items (cost * quantity)
                $calculatedCost = $receipt->receiptItems->sum(function ($item) {
                    return ($item->cost ?? 0) * ($item->quantity ?? 0);
                });

                // 4. Net sale (before rounding) = Gross sales - total discount - total adjustment
                $totalDiscount = $receipt->total_discount ?? 0;
                $adjustedPrice = $receipt->adjusted_price ?? 0;
                $totalCashRounding = $receipt->total_cash_rounding ?? 0;
                $calculatedNetSale = $calculatedGrossSale - $totalDiscount - $adjustedPrice;

                // 5. Total collected = Net sale + Rounding + Tax
                $totalTaxes = $receipt->total_taxes ?? 0;
                $calculatedTotalCollected = $calculatedNetSale + $totalCashRounding + $totalTaxes;

                // 6. Gross profit = Net sales - Total Cost
                $calculatedGrossProfit = $calculatedNetSale - $calculatedCost;

                // Round all calculated values to 2 decimal places
                $calculatedGrossSale = round($calculatedGrossSale, 2);
                $calculatedCost = round($calculatedCost, 2);
                $calculatedNetSale = round($calculatedNetSale, 2);
                $calculatedTotalCollected = round($calculatedTotalCollected, 2);
                $calculatedGrossProfit = round($calculatedGrossProfit, 2);

                // Validate values are within decimal(10,2) range: -99999999.99 to 99999999.99
                $maxValue = 99999999.99;
                $minValue = -99999999.99;
                $valuesOutOfRange = false;
                $outOfRangeFields = [];

                if ($calculatedGrossSale > $maxValue || $calculatedGrossSale < $minValue) {
                    $valuesOutOfRange = true;
                    $outOfRangeFields[] = "gross_sale: " . number_format($calculatedGrossSale, 2);
                }
                if ($calculatedCost > $maxValue || $calculatedCost < $minValue) {
                    $valuesOutOfRange = true;
                    $outOfRangeFields[] = "cost: " . number_format($calculatedCost, 2);
                }
                if ($calculatedNetSale > $maxValue || $calculatedNetSale < $minValue) {
                    $valuesOutOfRange = true;
                    $outOfRangeFields[] = "net_sale: " . number_format($calculatedNetSale, 2);
                }
                if ($calculatedTotalCollected > $maxValue || $calculatedTotalCollected < $minValue) {
                    $valuesOutOfRange = true;
                    $outOfRangeFields[] = "total_collected: " . number_format($calculatedTotalCollected, 2);
                }
                if ($calculatedGrossProfit > $maxValue || $calculatedGrossProfit < $minValue) {
                    $valuesOutOfRange = true;
                    $outOfRangeFields[] = "gross_profit: " . number_format($calculatedGrossProfit, 2);
                }

                // Skip receipts with out-of-range values
                if ($valuesOutOfRange) {
                    $totalSkipped++;
                    $errors[] = [
                        'receipt_id' => $receipt->id,
                        'show_uuid' => $receipt->show_uuid ?? 'N/A',
                        'created_at' => $receipt->created_at->format('Y-m-d H:i:s'),
                        'items_count' => $receipt->receiptItems->count(),
                        'out_of_range_fields' => implode(', ', $outOfRangeFields),
                        'reason' => 'Values exceed decimal(10,2) range',
                    ];
                    $progressBar->advance();
                    return; // Skip this receipt
                }

                // Get current values for comparison
                $currentGrossSale = round($receipt->gross_sale ?? 0, 2);
                $currentCost = round($receipt->cost ?? 0, 2);
                $currentNetSale = round($receipt->net_sale ?? 0, 2);
                $currentTotalCollected = round($receipt->total_collected ?? 0, 2);
                $currentGrossProfit = round($receipt->gross_profit ?? 0, 2);

                if ($receipt->receiptItems->isEmpty()) {
                    $totalNoItems++;
                } elseif (
                    $currentGrossSale == $calculatedGrossSale &&
                    $currentCost == $calculatedCost &&
                    $currentNetSale == $calculatedNetSale &&
                    $currentTotalCollected == $calculatedTotalCollected &&
                    $currentGrossProfit == $calculatedGrossProfit
                ) {
                    $totalMatched++;
                } else {
                    $totalUpdated++;

                    $discrepancies[] = [
                        'receipt_id' => $receipt->id,
                        'show_uuid' => $receipt->show_uuid ?? 'N/A',
                        'current_gross_sale' => $currentGrossSale,
                        'calculated_gross_sale' => $calculatedGrossSale,
                        'current_cost' => $currentCost,
                        'calculated_cost' => $calculatedCost,
                        'current_net_sale' => $currentNetSale,
                        'calculated_net_sale' => $calculatedNetSale,
                        'current_total_collected' => $currentTotalCollected,
                        'calculated_total_collected' => $calculatedTotalCollected,
                        'current_gross_profit' => $currentGrossProfit,
                        'calculated_gross_profit' => $calculatedGrossProfit,
                        'items_count' => $receipt->receiptItems->count(),
                        'created_at' => $receipt->created_at->format('Y-m-d H:i:s'),
                        'total_rounding' => $totalCashRounding,
                        'total_taxes' => $totalTaxes,
                    ];

                    // Update the receipt financial fields if not in dry-run mode
                    if (!$dryRun) {
                        try {
                            $receipt->update([
                                'gross_sale' => $calculatedGrossSale,
                                'cost' => $calculatedCost,
                                'net_sale' => $calculatedNetSale,
                                'total_collected' => $calculatedTotalCollected,
                                'gross_profit' => $calculatedGrossProfit,
                            ]);
                        } catch (\Exception $e) {
                            $errors[] = [
                                'receipt_id' => $receipt->id,
                                'show_uuid' => $receipt->show_uuid ?? 'N/A',
                                'created_at' => $receipt->created_at->format('Y-m-d H:i:s'),
                                'items_count' => $receipt->receiptItems->count(),
                                'error' => $e->getMessage(),
                                'reason' => 'Database update failed',
                            ];
                            $totalSkipped++;
                            $totalUpdated--; // Decrement since update failed
                        }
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
        $this->line("Receipt items " . ($dryRun ? "that would be " : "") . "updated: {$totalItemsUpdated}");
        $this->line("Receipts already correct: {$totalMatched}");
        $this->line("Receipts " . ($dryRun ? "that would be " : "") . "updated: {$totalUpdated}");
        $this->line("Receipts with no items: {$totalNoItems}");
        $this->line("Receipts skipped (errors/out-of-range): {$totalSkipped}");
        $this->newLine();

        // Display discrepancies if any
        if (!empty($discrepancies)) {
            $this->info('Receipts with discrepancies:');
            $this->newLine();

            // Show all discrepancies
            foreach ($discrepancies as $disc) {
                $this->line("Receipt: {$disc['show_uuid']} ({$disc['receipt_id']})");
                $this->line("  Created: {$disc['created_at']} | Items: {$disc['items_count']} | Rounding: " . number_format($disc['total_rounding'], 2));
                $this->line("  Gross Sale: " . number_format($disc['current_gross_sale'], 2) . " → " . number_format($disc['calculated_gross_sale'], 2));
                $this->line("  Cost: " . number_format($disc['current_cost'], 2) . " → " . number_format($disc['calculated_cost'], 2));
                $this->line("  Net Sale: " . number_format($disc['current_net_sale'], 2) . " → " . number_format($disc['calculated_net_sale'], 2));
                $this->line("  Total Collected: " . number_format($disc['current_total_collected'], 2) . " → " . number_format($disc['calculated_total_collected'], 2) . " (Net: {$disc['calculated_net_sale']} + Rounding: {$disc['total_rounding']} + Tax: {$disc['total_taxes']})");
                $this->line("  Gross Profit: " . number_format($disc['current_gross_profit'], 2) . " → " . number_format($disc['calculated_gross_profit'], 2));
                $this->newLine();
            }

            if (count($discrepancies) > 10) {
                $remaining = count($discrepancies) - 10;
                $this->line("... and {$remaining} more discrepancies");
                $this->newLine();
            }
        }

        // Display errors if any
        if (!empty($errors)) {
            $this->error('Receipts with errors:');
            $this->newLine();

            foreach ($errors as $error) {
                $this->line("Receipt: {$error['show_uuid']} ({$error['receipt_id']})");
                $this->line("  Created: {$error['created_at']} | Items: {$error['items_count']}");
                $this->line("  Reason: {$error['reason']}");
                if (isset($error['out_of_range_fields'])) {
                    $this->line("  Out of range: {$error['out_of_range_fields']}");
                }
                if (isset($error['error'])) {
                    $this->line("  Error: {$error['error']}");
                }
                $this->newLine();
            }
        }

        if ($dryRun && $totalUpdated > 0) {
            $this->warn("Run without --dry-run to apply these changes");
        } elseif (!$dryRun && $totalUpdated > 0) {
            $this->info("Successfully updated {$totalUpdated} receipts");
        }

        if ($totalSkipped > 0) {
            $this->warn("Skipped {$totalSkipped} receipts due to errors or out-of-range values");
        }

        return self::SUCCESS;
    }
}
