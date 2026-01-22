<?php

namespace App\Console\Commands;

use App\Models\Inventory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanupDuplicateInventories extends Command
{
    protected $signature = 'inventory:cleanup-duplicates {--dry-run : Show what would be deleted without actually deleting}';

    protected $description = 'Remove duplicate inventory entries, keeping only the latest one for each unique name';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        $this->info('Finding duplicate inventory entries...');

        // Find all duplicate names grouped by company_id
        $duplicates = DB::table('inventories')
            ->select('name', 'company_id', DB::raw('COUNT(*) as count'))
            ->groupBy('name', 'company_id')
            ->having(DB::raw('COUNT(*)'), '>', 1)
            ->get();

        if ($duplicates->isEmpty()) {
            $this->info('No duplicate inventory names found.');
            return self::SUCCESS;
        }

        $this->info("Found {$duplicates->count()} groups of duplicates");
        $this->newLine();

        $totalDeleted = 0;

        foreach ($duplicates as $duplicate) {
            $name = $duplicate->name;
            $companyId = $duplicate->company_id;
            $count = $duplicate->count;

            $this->info("Processing: '{$name}' (Company ID: {$companyId}, Count: {$count})");

            // Get all inventories with this name and company_id, ordered by created_at desc
            $inventoriesToDelete = Inventory::where('name', $name)
                ->where('company_id', $companyId)
                ->orderBy('created_at', 'desc')
                ->skip(1) // Skip the first (latest) one
                ->get();

            $deleteCount = $inventoriesToDelete->count();
            $totalDeleted += $deleteCount;

            if ($dryRun) {
                $this->line("  [DRY RUN] Would delete {$deleteCount} entries:");
                foreach ($inventoriesToDelete as $inventory) {
                    $this->line("    - ID: {$inventory->id}, Created: {$inventory->created_at}");
                }
            } else {
                // Delete related data before deleting inventory
                foreach ($inventoriesToDelete as $inventory) {
                    // Delete inventory transactions
                    $transactionCount = $inventory->transactions()->count();
                    if ($transactionCount > 0) {
                        $this->line("  Deleting {$transactionCount} inventory transactions for ID: {$inventory->id}");
                        $inventory->transactions()->delete();
                    }

                    // Delete inventory-outlet relationships
                    $outletCount = $inventory->outlets()->count();
                    if ($outletCount > 0) {
                        $this->line("  Detaching {$outletCount} outlets for ID: {$inventory->id}");
                        $inventory->outlets()->detach();
                    }

                    // Delete the inventory record
                    $inventory->delete();
                    $this->line("  Deleted inventory ID: {$inventory->id}");
                }

                $this->line("  ✓ Deleted {$deleteCount} entries");
            }

            $this->newLine();
        }

        $this->newLine();
        if ($dryRun) {
            $this->info("=== DRY RUN COMPLETE ===");
            $this->info("Total duplicates that would be deleted: {$totalDeleted}");
            $this->info("Run without --dry-run to actually delete them");
        } else {
            $this->info("=== CLEANUP COMPLETE ===");
            $this->info("Total duplicates deleted: {$totalDeleted}");
        }

        return self::SUCCESS;
    }
}
