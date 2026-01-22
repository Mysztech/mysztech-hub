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

        // Find all inventory IDs that are duplicates and not the latest
        // We use a subquery to find the IDs to delete
        $idsToDelete = Inventory::whereIn('id', function ($query) {
            $query->select('i.id')
                ->from('inventories as i')
                ->joinSub(
                    DB::table('inventories')
                        ->select('name', 'company_id', DB::raw('MAX(created_at) as latest_created_at'))
                        ->groupBy('name', 'company_id')
                        ->having(DB::raw('COUNT(*)'), '>', 1),
                    'duplicates',
                    function ($join) {
                        $join->on('i.name', '=', 'duplicates.name')
                            ->on('i.company_id', '=', 'duplicates.company_id');
                    }
                )
                ->where('i.created_at', '<', DB::raw('duplicates.latest_created_at'));
        })->get();

        if ($idsToDelete->isEmpty()) {
            $this->info('No duplicate inventory names found.');
            return self::SUCCESS;
        }

        $this->info("Found {$idsToDelete->count()} duplicate entries to delete");
        $this->newLine();

        $totalDeleted = 0;

        foreach ($idsToDelete as $inventory) {
            $this->info("Processing: '{$inventory->name}' (ID: {$inventory->id}, Created: {$inventory->created_at})");

            $deleteCount = 1;
            $totalDeleted += $deleteCount;

            if ($dryRun) {
                $this->line("  [DRY RUN] Would delete this entry:");
                $this->line("    - ID: {$inventory->id}, Name: {$inventory->name}, Created: {$inventory->created_at}");
            } else {
                // Delete related data before deleting inventory
                // Delete inventory transactions
                $transactionCount = $inventory->transactions()->count();
                if ($transactionCount > 0) {
                    $this->line("  Deleting {$transactionCount} inventory transactions");
                    $inventory->transactions()->delete();
                }

                // Delete inventory-outlet relationships
                $outletCount = $inventory->outlets()->count();
                if ($outletCount > 0) {
                    $this->line("  Detaching {$outletCount} outlets");
                    $inventory->outlets()->detach();
                }

                // Delete the inventory record
                $inventory->delete();
                $this->line("  ✓ Deleted inventory ID: {$inventory->id}");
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
