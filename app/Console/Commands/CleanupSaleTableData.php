<?php

namespace App\Console\Commands;

use App\Console\Concerns\ScopesToCompany;
use App\Models\Sale;
use App\Models\Table;
use Illuminate\Console\Command;

class CleanupSaleTableData extends Command
{
    use ScopesToCompany;

    protected $signature = 'sales:cleanup-table-data {--dry-run : Show what would be updated without actually updating} {--company= : Limit to a single company ID}';

    protected $description = 'Clean up sale table_id and table_name based on table relationships and status';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        $this->info('Starting sale and table data cleanup...');
        $this->newLine();

        // Step 1: Clean up sales with invalid table references
        $salesCleaned = $this->cleanupSales($dryRun);

        $this->newLine(2);

        // Step 2: Clean up tables with invalid sale references
        $tablesCleaned = $this->cleanupTables($dryRun);

        $this->newLine(2);

        // Summary
        if ($dryRun) {
            $this->info('=== DRY RUN COMPLETE ===');
            $this->info("Total sales that would be cleaned: {$salesCleaned}");
            $this->info("Total tables that would be cleaned: {$tablesCleaned}");
            $this->newLine();
            $this->info('Run without --dry-run to actually clean them');
            $this->info('Add -v flag to see detailed output');
        } else {
            $this->info('=== CLEANUP COMPLETE ===');
            $this->info("Total sales cleaned: {$salesCleaned}");
            $this->info("Total tables cleaned: {$tablesCleaned}");
        }

        return self::SUCCESS;
    }

    /**
     * Clean up sales with invalid table references
     */
    private function cleanupSales(bool $dryRun): int
    {
        $this->info('=== Step 1: Cleaning up sales with invalid table references ===');

        $totalCleaned = 0;

        // Get all sales that have table_id and table_name
        $sales = $this->limitToOutlets(
            Sale::whereNotNull('table_id')->whereNotNull('table_name'),
            $this->companyOutletIds(),
        )->get();

        $this->info("Found {$sales->count()} sales with table data to check");
        $this->newLine();

        $progressBar = $this->output->createProgressBar($sales->count());
        $progressBar->start();

        foreach ($sales as $sale) {
            $shouldCleanup = false;
            $reason = '';

            // Search for the table by table_id
            $table = Table::find($sale->table_id);

            if (! $table) {
                // Table not found
                $shouldCleanup = true;
                $reason = 'Table not found';
            } else {
                // Table found - check conditions
                if (in_array($table->status, [2, 3])) {
                    // Status is 2 (Unoccupied) or 3 (Disabled)
                    $shouldCleanup = true;
                    $reason = "Table status is {$table->status} (Unoccupied/Disabled)";
                } elseif ($table->sale_id !== $sale->id) {
                    // Sale ID doesn't match
                    $shouldCleanup = true;
                    $reason = "Table sale_id doesn't match (Table: {$table->sale_id}, Sale: {$sale->id})";
                }
                // If status is 1 (Occupied) AND sale_id matches, keep it
            }

            if ($shouldCleanup) {
                $totalCleaned++;

                if (! $dryRun) {
                    $sale->table_id = null;
                    $sale->table_name = null;
                    $sale->save();
                }

                if ($this->output->isVerbose()) {
                    $this->newLine();
                    $this->line("  Sale ID: {$sale->id} - Cleaned: {$reason}");
                }
            }

            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine();

        return $totalCleaned;
    }

    /**
     * Clean up tables with invalid sale references
     */
    private function cleanupTables(bool $dryRun): int
    {
        $this->info('=== Step 2: Cleaning up tables with invalid sale references ===');

        $totalCleaned = 0;

        // Get all tables that have sale_id
        $tables = $this->limitToOutlets(Table::whereNotNull('sale_id'), $this->companyOutletIds())->get();

        $this->info("Found {$tables->count()} tables with sale data to check");
        $this->newLine();

        $progressBar = $this->output->createProgressBar($tables->count());
        $progressBar->start();

        foreach ($tables as $table) {
            $shouldCleanup = false;
            $reason = '';

            // Search for the sale by sale_id
            $sale = Sale::find($table->sale_id);

            if (! $sale) {
                // Sale not found
                $shouldCleanup = true;
                $reason = 'Sale not found';
            } elseif (is_null($sale->table_id)) {
                // Sale's table_id is null
                $shouldCleanup = true;
                $reason = "Sale's table_id is null";
            }

            if ($shouldCleanup) {
                $totalCleaned++;

                if (! $dryRun) {
                    $table->sale_id = null;
                    $table->status = 2; // Set to Unoccupied
                    $table->save();
                }

                if ($this->output->isVerbose()) {
                    $this->newLine();
                    $this->line("  Table ID: {$table->id} - Cleaned: {$reason}, Status set to 2 (Unoccupied)");
                }
            }

            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine();

        return $totalCleaned;
    }
}
