<?php

namespace App\Console\Commands;

use App\Console\Concerns\ScopesToCompany;
use App\Models\Sale;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanupDuplicateSales extends Command
{
    use ScopesToCompany;

    protected $signature = 'sales:cleanup-duplicates {--dry-run : Show what would be deleted without actually deleting} {--company= : Limit to a single company ID}';

    protected $description = 'Remove duplicate sales based on predefined_order_id or table_id, keeping only the latest one';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        $this->info('Starting duplicate sales cleanup...');
        $this->newLine();

        $totalDeleted = 0;

        // Process duplicates by predefined_order_id
        $this->info('=== Checking for duplicate sales by predefined_order_id ===');
        $deletedByPredefinedOrder = $this->processDuplicates('predefined_order_id', $dryRun);
        $totalDeleted += $deletedByPredefinedOrder;
        $this->newLine();

        // Process duplicates by table_id
        $this->info('=== Checking for duplicate sales by table_id ===');
        $deletedByTableId = $this->processDuplicates('table_id', $dryRun);
        $totalDeleted += $deletedByTableId;
        $this->newLine();

        // Summary
        $this->newLine();
        if ($dryRun) {
            $this->info('=== DRY RUN COMPLETE ===');
            $this->info('Total sales that would be deleted:');
            $this->line("  - By predefined_order_id: {$deletedByPredefinedOrder}");
            $this->line("  - By table_id: {$deletedByTableId}");
            $this->line("  - Total: {$totalDeleted}");
            $this->newLine();
            $this->info('Run without --dry-run to actually delete them');
        } else {
            $this->info('=== CLEANUP COMPLETE ===');
            $this->info('Total sales deleted:');
            $this->line("  - By predefined_order_id: {$deletedByPredefinedOrder}");
            $this->line("  - By table_id: {$deletedByTableId}");
            $this->line("  - Total: {$totalDeleted}");
        }

        return self::SUCCESS;
    }

    /**
     * Process and delete duplicate sales based on the given column
     */
    private function processDuplicates(string $column, bool $dryRun): int
    {
        $outletIds = $this->companyOutletIds();

        // Find all sale IDs that are duplicates and not the latest. With --company, both
        // the duplicate groups and the rows to delete are limited to that company's outlets,
        // so a newer sale elsewhere can never mark one of this company's sales as a duplicate.
        $idsToDelete = Sale::whereIn('id', function ($query) use ($column, $outletIds) {
            $query->select('s.id')
                ->from('sales as s')
                ->joinSub(
                    $this->limitToOutlets(DB::table('sales'), $outletIds)
                        ->select($column, DB::raw('MAX(created_at) as latest_created_at'))
                        ->whereNotNull($column)
                        ->groupBy($column)
                        ->having(DB::raw('COUNT(*)'), '>', 1),
                    'duplicates',
                    function ($join) use ($column) {
                        $join->on("s.{$column}", '=', "duplicates.{$column}");
                    }
                )
                ->where('s.created_at', '<', DB::raw('duplicates.latest_created_at'));

            $this->limitToOutlets($query, $outletIds, 's.outlet_id');
        })->get();

        if ($idsToDelete->isEmpty()) {
            $this->info("No duplicate sales found by {$column}.");

            return 0;
        }

        $this->info("Found {$idsToDelete->count()} duplicate sale(s) to delete by {$column}");
        $this->newLine();

        $totalDeleted = 0;

        foreach ($idsToDelete as $sale) {
            $columnValue = $sale->$column ?? 'NULL';
            $this->info("Processing Sale ID: {$sale->id}");
            $this->line("  {$column}: {$columnValue}");
            $this->line("  Created: {$sale->created_at}");
            $this->line("  Total Price: {$sale->total_price}");
            $this->line("  Sale Items: {$sale->saleItems()->count()}");

            if ($dryRun) {
                $this->line('  [DRY RUN] Would delete this sale');
            } else {
                $saleItemsCount = $sale->saleItems()->count();

                DB::transaction(function () use ($sale, $saleItemsCount) {
                    // Delete related sale items first (bulk query delete, so no model events / deleted_models rows)
                    if ($saleItemsCount > 0) {
                        $this->line("  Deleting {$saleItemsCount} sale item(s)");
                        $sale->saleItems()->delete();
                    }

                    // Delete the sale silently: no model events, so no deleted_models row and no data-sync/broadcast
                    Sale::withoutEvents(fn () => $sale->delete());
                });

                $this->line("  ✓ Deleted sale ID: {$sale->id}");
            }

            $totalDeleted++;
            $this->newLine();
        }

        return $totalDeleted;
    }
}
