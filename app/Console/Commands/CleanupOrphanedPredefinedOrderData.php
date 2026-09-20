<?php

namespace App\Console\Commands;

use App\Console\Concerns\ScopesToCompany;
use App\Models\PredefinedOrder;
use App\Models\Sale;
use App\Models\SaleModifier;
use App\Models\SaleModifierOption;
use App\Models\SaleVariant;
use App\Models\SaleVariantOption;
use App\Models\Table;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

class CleanupOrphanedPredefinedOrderData extends Command
{
    use ScopesToCompany;

    protected $signature = 'sales:cleanup-orphaned-predefined-orders {--dry-run : Show what would be deleted without actually deleting} {--company= : Limit to a single company ID}';

    protected $description = 'Cleanup charged sales, orphaned sales/tables data, unoccupied predefined order sales, duplicate table references (keeps latest), invalid predefined orders (deletes custom, nullifies non-custom), and stale occupied predefined orders without a sale (set to unoccupied)';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        $this->info('Searching for orphaned and invalid data...');
        $this->newLine();

        // Find sales with charged_at not null (completed/charged sales)
        // With --company every candidate set below is limited to that company's outlets.
        // The "valid ID" lists stay global on purpose: a reference that resolves to a record
        // anywhere is not treated as orphaned, so scoping can only ever clean less, never more.
        $outletIds = $this->companyOutletIds();

        $chargedSales = $this->limitToOutlets(Sale::whereNotNull('charged_at'), $outletIds)->get();

        // Get all valid predefined order IDs
        $validPredefinedOrderIds = PredefinedOrder::pluck('id')->toArray();

        // Find orphaned sales
        $orphanedSales = $this->limitToOutlets(
            Sale::whereNotNull('predefined_order_id')->whereNotIn('predefined_order_id', $validPredefinedOrderIds),
            $outletIds,
        )->get();

        // Find orphaned tables
        $orphanedTables = $this->limitToOutlets(
            Table::whereNotNull('predefined_order_id')->whereNotIn('predefined_order_id', $validPredefinedOrderIds),
            $outletIds,
        )->get();

        // Find custom predefined orders not attached to any sale
        $customPredefinedOrders = $this->limitToOutlets(
            PredefinedOrder::where('is_custom', true)->whereDoesntHave('sales'),
            $outletIds,
        )->get();

        // Find non-custom predefined orders with invalid table_id (will nullify table_id)
        $validTableIds = Table::pluck('id')->toArray();
        $invalidTablePredefinedOrders = $this->limitToOutlets(
            PredefinedOrder::where('is_custom', false)->whereNotNull('table_id')->whereNotIn('table_id', $validTableIds),
            $outletIds,
        )->get();

        // Find sales with duplicate table_id
        $duplicateTableSales = $this->limitToOutlets(Sale::whereNotNull('table_id'), $outletIds)
            ->select('table_id')
            ->groupBy('table_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('table_id')
            ->toArray();

        $duplicateSalesData = [];
        foreach ($duplicateTableSales as $tableId) {
            $duplicateSalesData[$tableId] = $this->limitToOutlets(Sale::where('table_id', $tableId), $outletIds)->get();
        }

        // Find sales related to unoccupied predefined orders
        $unoccupiedPredefinedOrderSales = $this->limitToOutlets(Sale::whereNotNull('predefined_order_id'), $outletIds)
            ->whereHas('predefinedOrder', function ($query) {
                $query->where('is_occupied', false);
            })
            ->with('predefinedOrder')
            ->get();

        // Find non-custom predefined orders flagged occupied but with no sale, left that way for
        // longer than the grace period (a sale still syncing from a device looks the same when fresh)
        $staleOccupiedHours = $this->staleOccupiedHours();
        $staleOccupiedPredefinedOrders = $this->staleOccupiedPredefinedOrders($outletIds, $staleOccupiedHours)->get();

        // Check if anything needs cleanup
        if (
            $chargedSales->isEmpty() && $orphanedSales->isEmpty() && $orphanedTables->isEmpty() &&
            $customPredefinedOrders->isEmpty() && $invalidTablePredefinedOrders->isEmpty() &&
            empty($duplicateSalesData) && $unoccupiedPredefinedOrderSales->isEmpty() &&
            $staleOccupiedPredefinedOrders->isEmpty()
        ) {
            $this->info('✓ No orphaned or invalid data found. Everything is clean!');

            return self::SUCCESS;
        }

        // Display summary
        $this->warn('=== ORPHANED/INVALID DATA FOUND ===');
        if (! $chargedSales->isEmpty()) {
            $this->warn("Found {$chargedSales->count()} charged sales");
        }
        if (! $orphanedSales->isEmpty()) {
            $this->warn("Found {$orphanedSales->count()} orphaned sales");
        }
        if (! $orphanedTables->isEmpty()) {
            $this->warn("Found {$orphanedTables->count()} orphaned tables");
        }
        if (! $customPredefinedOrders->isEmpty()) {
            $this->warn("Found {$customPredefinedOrders->count()} custom predefined orders without sales");
        }
        if (! $invalidTablePredefinedOrders->isEmpty()) {
            $this->warn("Found {$invalidTablePredefinedOrders->count()} non-custom predefined orders with invalid table_id");
        }
        if (! empty($duplicateSalesData)) {
            $totalDuplicateSales = array_sum(array_map(fn ($sales) => $sales->count(), $duplicateSalesData));
            $this->warn("Found {$totalDuplicateSales} sales sharing ".count($duplicateSalesData).' table(s) (duplicates)');
        }
        if (! $unoccupiedPredefinedOrderSales->isEmpty()) {
            $this->warn("Found {$unoccupiedPredefinedOrderSales->count()} sales related to unoccupied predefined orders");
        }
        if (! $staleOccupiedPredefinedOrders->isEmpty()) {
            $this->warn("Found {$staleOccupiedPredefinedOrders->count()} occupied predefined orders without a sale (untouched for {$staleOccupiedHours}h+)");
        }
        $this->newLine();

        // Process charged sales (sales with charged_at not null)
        if (! $chargedSales->isEmpty()) {
            $this->info('--- Processing Charged Sales ---');
            $this->newLine();

            $totalSaleItems = 0;
            $totalSaleModifiers = 0;
            $totalSaleModifierOptions = 0;
            $totalSaleVariants = 0;
            $totalSaleVariantOptions = 0;

            foreach ($chargedSales as $sale) {
                $this->info("Sale ID: {$sale->id}");
                $this->line("  - Charged At: {$sale->charged_at}");
                $this->line("  - Outlet ID: {$sale->outlet_id}");
                $this->line("  - Created at: {$sale->created_at}");
                $this->line("  - Running Number: {$sale->running_number}");

                // Count related records
                $saleItemsCount = $sale->saleItems()->count();
                $totalSaleItems += $saleItemsCount;

                if ($saleItemsCount > 0) {
                    $this->line("  - Sale Items: {$saleItemsCount}");

                    // Count modifiers and variants using Eloquent
                    $saleItemIds = $sale->saleItems()->pluck('id');

                    $saleModifiersCount = SaleModifier::whereIn('sale_item_id', $saleItemIds)->count();

                    $saleModifierOptionsCount = 0;
                    if ($saleModifiersCount > 0) {
                        $saleModifierIds = SaleModifier::whereIn('sale_item_id', $saleItemIds)->pluck('id');

                        $saleModifierOptionsCount = SaleModifierOption::whereIn('sale_modifier_id', $saleModifierIds)->count();

                        $totalSaleModifiers += $saleModifiersCount;
                        $totalSaleModifierOptions += $saleModifierOptionsCount;

                        $this->line("    - Sale Modifiers: {$saleModifiersCount}");
                        $this->line("    - Sale Modifier Options: {$saleModifierOptionsCount}");
                    }

                    $saleVariantsCount = SaleVariant::whereIn('sale_item_id', $saleItemIds)->count();

                    $saleVariantOptionsCount = 0;
                    if ($saleVariantsCount > 0) {
                        $saleVariantOptionIds = SaleVariant::whereIn('sale_item_id', $saleItemIds)
                            ->pluck('sale_variant_option_id');

                        $saleVariantOptionsCount = SaleVariantOption::whereIn('id', $saleVariantOptionIds)->count();

                        $totalSaleVariants += $saleVariantsCount;
                        $totalSaleVariantOptions += $saleVariantOptionsCount;

                        $this->line("    - Sale Variants: {$saleVariantsCount}");
                        if ($saleVariantOptionsCount > 0) {
                            $this->line("    - Sale Variant Options: {$saleVariantOptionsCount}");
                        }
                    }
                }

                if ($dryRun) {
                    $this->line('  [DRY RUN] Would delete this sale and all related data');
                } else {
                    // Delete the sale (cascade should handle related data)
                    // Disable deleted models tracking to avoid duplicate key errors
                    $sale->deleteWithoutKeeping();
                    $this->line('  ✓ Deleted sale and related data');
                }

                $this->newLine();
            }

            $this->info('Charged Sales Summary:');
            $this->line("  - Total Sales: {$chargedSales->count()}");
            $this->line("  - Total Sale Items: {$totalSaleItems}");
            if ($totalSaleModifiers > 0) {
                $this->line("  - Total Sale Modifiers: {$totalSaleModifiers}");
                $this->line("  - Total Sale Modifier Options: {$totalSaleModifierOptions}");
            }
            if ($totalSaleVariants > 0) {
                $this->line("  - Total Sale Variants: {$totalSaleVariants}");
                if ($totalSaleVariantOptions > 0) {
                    $this->line("  - Total Sale Variant Options: {$totalSaleVariantOptions}");
                }
            }
            $this->newLine();
        }

        // Process orphaned sales
        if (! $orphanedSales->isEmpty()) {
            $this->info('--- Processing Orphaned Sales ---');
            $this->newLine();

            $totalSaleItems = 0;
            $totalSaleModifiers = 0;
            $totalSaleModifierOptions = 0;
            $totalSaleVariants = 0;
            $totalSaleVariantOptions = 0;

            foreach ($orphanedSales as $sale) {
                $this->info("Sale ID: {$sale->id}");
                $this->line("  - Predefined Order ID (missing): {$sale->predefined_order_id}");
                $this->line("  - Outlet ID: {$sale->outlet_id}");
                $this->line("  - Created at: {$sale->created_at}");
                $this->line("  - Running Number: {$sale->running_number}");

                // Count related records
                $saleItemsCount = $sale->saleItems()->count();
                $totalSaleItems += $saleItemsCount;

                if ($saleItemsCount > 0) {
                    $this->line("  - Sale Items: {$saleItemsCount}");

                    // Count modifiers and variants using Eloquent
                    $saleItemIds = $sale->saleItems()->pluck('id');

                    $saleModifiersCount = SaleModifier::whereIn('sale_item_id', $saleItemIds)->count();

                    $saleModifierOptionsCount = 0;
                    if ($saleModifiersCount > 0) {
                        $saleModifierIds = SaleModifier::whereIn('sale_item_id', $saleItemIds)->pluck('id');

                        $saleModifierOptionsCount = SaleModifierOption::whereIn('sale_modifier_id', $saleModifierIds)->count();

                        $totalSaleModifiers += $saleModifiersCount;
                        $totalSaleModifierOptions += $saleModifierOptionsCount;

                        $this->line("    - Sale Modifiers: {$saleModifiersCount}");
                        $this->line("    - Sale Modifier Options: {$saleModifierOptionsCount}");
                    }

                    $saleVariantsCount = SaleVariant::whereIn('sale_item_id', $saleItemIds)->count();

                    $saleVariantOptionsCount = 0;
                    if ($saleVariantsCount > 0) {
                        $saleVariantOptionIds = SaleVariant::whereIn('sale_item_id', $saleItemIds)
                            ->pluck('sale_variant_option_id');

                        $saleVariantOptionsCount = SaleVariantOption::whereIn('id', $saleVariantOptionIds)->count();

                        $totalSaleVariants += $saleVariantsCount;
                        $totalSaleVariantOptions += $saleVariantOptionsCount;

                        $this->line("    - Sale Variants: {$saleVariantsCount}");
                        if ($saleVariantOptionsCount > 0) {
                            $this->line("    - Sale Variant Options: {$saleVariantOptionsCount}");
                        }
                    }
                }

                if ($dryRun) {
                    $this->line('  [DRY RUN] Would delete this sale and all related data');
                } else {
                    // Delete the sale (cascade should handle related data)
                    // Disable deleted models tracking to avoid duplicate key errors
                    $sale->deleteWithoutKeeping();
                    $this->line('  ✓ Deleted sale and related data');
                }

                $this->newLine();
            }

            $this->info('Sales Summary:');
            $this->line("  - Total Sales: {$orphanedSales->count()}");
            $this->line("  - Total Sale Items: {$totalSaleItems}");
            if ($totalSaleModifiers > 0) {
                $this->line("  - Total Sale Modifiers: {$totalSaleModifiers}");
                $this->line("  - Total Sale Modifier Options: {$totalSaleModifierOptions}");
            }
            if ($totalSaleVariants > 0) {
                $this->line("  - Total Sale Variants: {$totalSaleVariants}");
                if ($totalSaleVariantOptions > 0) {
                    $this->line("  - Total Sale Variant Options: {$totalSaleVariantOptions}");
                }
            }
            $this->newLine();
        }

        // Process orphaned tables
        if (! $orphanedTables->isEmpty()) {
            $this->info('--- Processing Orphaned Tables ---');
            $this->newLine();

            foreach ($orphanedTables as $table) {
                $this->info("Table ID: {$table->id}");
                $this->line("  - Table Name: {$table->name}");
                $this->line("  - Predefined Order ID (missing): {$table->predefined_order_id}");
                $this->line("  - Outlet ID: {$table->outlet_id}");
                $this->line("  - Created at: {$table->created_at}");

                if ($dryRun) {
                    $this->line('  [DRY RUN] Would set predefined_order_id to NULL');
                } else {
                    // Set predefined_order_id to NULL instead of deleting the table
                    $table->predefined_order_id = null;
                    $table->save();
                    $this->line('  ✓ Set predefined_order_id to NULL');
                }

                $this->newLine();
            }

            $this->info('Tables Summary:');
            $this->line("  - Total Tables updated: {$orphanedTables->count()}");
            $this->newLine();
        }

        // Process custom predefined orders not attached to any sale
        if (! $customPredefinedOrders->isEmpty()) {
            $this->info('--- Processing Custom Predefined Orders Not Attached to Any Sale ---');
            $this->newLine();

            foreach ($customPredefinedOrders as $predefinedOrder) {
                $this->info("Predefined Order ID: {$predefinedOrder->id}");
                $this->line('  - Is Custom: true');
                $this->line("  - Outlet ID: {$predefinedOrder->outlet_id}");
                $this->line("  - Created at: {$predefinedOrder->created_at}");

                if ($dryRun) {
                    $this->line('  [DRY RUN] Would delete this predefined order');
                } else {
                    $predefinedOrder->deleteWithoutKeeping();
                    $this->line('  ✓ Deleted predefined order');
                }

                $this->newLine();
            }

            $this->info('Custom Predefined Orders Summary:');
            $this->line("  - Total: {$customPredefinedOrders->count()}");
            $this->newLine();
        }

        // Process non-custom predefined orders with invalid table_id
        if (! $invalidTablePredefinedOrders->isEmpty()) {
            $this->info('--- Processing Non-Custom Predefined Orders with Invalid Table ---');
            $this->newLine();

            foreach ($invalidTablePredefinedOrders as $predefinedOrder) {
                $this->info("Predefined Order ID: {$predefinedOrder->id}");
                $this->line('  - Table ID (invalid): '.($predefinedOrder->table_id ?? 'NULL'));
                $this->line('  - Is Custom: false');
                $this->line("  - Outlet ID: {$predefinedOrder->outlet_id}");
                $this->line("  - Created at: {$predefinedOrder->created_at}");

                if ($dryRun) {
                    $this->line('  [DRY RUN] Would set table_id to NULL');
                } else {
                    $predefinedOrder->table_id = null;
                    $predefinedOrder->save();
                    $this->line('  ✓ Set table_id to NULL');
                }

                $this->newLine();
            }

            $this->info('Invalid Table Predefined Orders Summary:');
            $this->line("  - Total updated: {$invalidTablePredefinedOrders->count()}");
            $this->newLine();
        }

        // Process sales with duplicate table_id
        if (! empty($duplicateSalesData)) {
            $this->info('--- Processing Sales with Duplicate Table References ---');
            $this->newLine();

            $totalSalesDeleted = 0;
            $totalSalesKept = 0;

            foreach ($duplicateSalesData as $tableId => $duplicateSales) {
                $this->info("Table ID: {$tableId} - {$duplicateSales->count()} sales referencing it");

                // Sort by updated_at descending (latest first)
                $sortedSales = $duplicateSales->sortByDesc('updated_at')->values();

                // Keep the latest (first after sorting)
                $latestSale = $sortedSales->first();
                $salesToDelete = $sortedSales->slice(1);

                $this->line("  - Latest sale (keeping): ID {$latestSale->id} - Updated: {$latestSale->updated_at}");
                $totalSalesKept++;

                if ($salesToDelete->isNotEmpty()) {
                    $this->line('  - Older sales (deleting):');

                    foreach ($salesToDelete as $sale) {
                        $this->line("    Sale ID: {$sale->id} - Updated: {$sale->updated_at}");

                        if ($dryRun) {
                            $this->line('      [DRY RUN] Would delete this sale and all related data');
                        } else {
                            $sale->deleteWithoutKeeping();
                            $totalSalesDeleted++;
                            $this->line('      ✓ Deleted sale and related data');
                        }
                    }
                }

                // Update table to point to the latest sale if it doesn't already
                $table = Table::find($tableId);
                if ($table && $table->sale_id !== $latestSale->id) {
                    if ($dryRun) {
                        $this->line("  [DRY RUN] Would update table.sale_id to {$latestSale->id}");
                    } else {
                        $table->sale_id = $latestSale->id;
                        $table->status = 1; // Set to Occupied
                        $table->save();
                        $this->line("  ✓ Updated table.sale_id to {$latestSale->id}");
                    }
                }

                $this->newLine();
            }

            $this->info('Duplicate Table Sales Summary:');
            $this->line('  - Tables with duplicates: '.count($duplicateSalesData));
            $this->line("  - Sales kept (latest): {$totalSalesKept}");
            $this->line("  - Sales deleted (older): {$totalSalesDeleted}");
            $this->newLine();
        }

        // Process sales related to unoccupied predefined orders
        if (! $unoccupiedPredefinedOrderSales->isEmpty()) {
            $this->info('--- Processing Sales Related to Unoccupied Predefined Orders ---');
            $this->newLine();

            $totalSalesDeleted = 0;
            $totalCustomOrdersDeleted = 0;
            $processedOrderIds = [];

            foreach ($unoccupiedPredefinedOrderSales as $sale) {
                $predefinedOrder = $sale->predefinedOrder;

                $this->info("Sale ID: {$sale->id}");
                $this->line("  - Predefined Order ID: {$predefinedOrder->id}");
                $this->line('  - Predefined Order is_occupied: '.($predefinedOrder->is_occupied ? 'true' : 'false'));
                $this->line('  - Predefined Order is_custom: '.($predefinedOrder->is_custom ? 'true' : 'false'));
                $this->line("  - Created at: {$sale->created_at}");

                if ($dryRun) {
                    $this->line('  [DRY RUN] Would delete this sale and all related data');
                    if ($predefinedOrder->is_custom && ! in_array($predefinedOrder->id, $processedOrderIds)) {
                        $this->line('  [DRY RUN] Would also delete the custom predefined order');
                    }
                } else {
                    $sale->deleteWithoutKeeping();
                    $totalSalesDeleted++;
                    $this->line('  ✓ Deleted sale and related data');

                    // Delete custom predefined order if not already processed
                    if ($predefinedOrder->is_custom && ! in_array($predefinedOrder->id, $processedOrderIds)) {
                        $predefinedOrder->deleteWithoutKeeping();
                        $totalCustomOrdersDeleted++;
                        $processedOrderIds[] = $predefinedOrder->id;
                        $this->line('  ✓ Deleted custom predefined order');
                    }
                }

                $this->newLine();
            }

            $this->info('Unoccupied Predefined Order Sales Summary:');
            $this->line("  - Total sales deleted: {$totalSalesDeleted}");
            if ($totalCustomOrdersDeleted > 0) {
                $this->line("  - Custom predefined orders deleted: {$totalCustomOrdersDeleted}");
            }
            $this->newLine();
        }

        // Process occupied predefined orders that have no sale. Looked up again here because the
        // deletions above can leave more orders occupied with no sale than were found at the start.
        if (! $dryRun) {
            $staleOccupiedPredefinedOrders = $this->staleOccupiedPredefinedOrders($outletIds, $staleOccupiedHours)->get();
        }

        if (! $staleOccupiedPredefinedOrders->isEmpty()) {
            $this->info('--- Processing Occupied Predefined Orders Without a Sale ---');
            $this->newLine();

            foreach ($staleOccupiedPredefinedOrders as $predefinedOrder) {
                $this->info("Predefined Order ID: {$predefinedOrder->id}");
                $this->line("  - Name: {$predefinedOrder->name}");
                $this->line("  - Outlet ID: {$predefinedOrder->outlet_id}");
                $this->line("  - Last updated: {$predefinedOrder->updated_at}");

                if ($dryRun) {
                    $this->line('  [DRY RUN] Would set is_occupied to false');
                } else {
                    // A normal save bumps updated_at, which is what devices pull changes by.
                    $predefinedOrder->is_occupied = false;
                    $predefinedOrder->save();
                    $this->line('  ✓ Set is_occupied to false');
                }

                $this->newLine();
            }

            $this->info('Occupied Predefined Orders Without a Sale Summary:');
            $this->line("  - Total: {$staleOccupiedPredefinedOrders->count()}");
            $this->newLine();
        }

        // Final summary
        $this->newLine();
        if ($dryRun) {
            $this->warn('=== DRY RUN COMPLETE ===');
            $this->info('Summary of what would be cleaned up:');
            if (! $chargedSales->isEmpty()) {
                $this->info("  - {$chargedSales->count()} charged sales (and all related data) would be deleted");
            }
            if (! $orphanedSales->isEmpty()) {
                $this->info("  - {$orphanedSales->count()} orphaned sales (and all related data) would be deleted");
            }
            if (! $orphanedTables->isEmpty()) {
                $this->info("  - {$orphanedTables->count()} tables would have predefined_order_id set to NULL");
            }
            if (! $customPredefinedOrders->isEmpty()) {
                $this->info("  - {$customPredefinedOrders->count()} custom predefined orders would be deleted");
            }
            if (! $invalidTablePredefinedOrders->isEmpty()) {
                $this->info("  - {$invalidTablePredefinedOrders->count()} non-custom predefined orders would have table_id set to NULL");
            }
            if (! empty($duplicateSalesData)) {
                $totalDuplicates = array_sum(array_map(fn ($sales) => $sales->count() - 1, $duplicateSalesData));
                $this->info("  - {$totalDuplicates} older duplicate table reference sales would be deleted (keeping latest)");
            }
            if (! $unoccupiedPredefinedOrderSales->isEmpty()) {
                $customCount = $unoccupiedPredefinedOrderSales->filter(fn ($s) => $s->predefinedOrder->is_custom)->unique('predefined_order_id')->count();
                $this->info("  - {$unoccupiedPredefinedOrderSales->count()} sales related to unoccupied predefined orders would be deleted");
                if ($customCount > 0) {
                    $this->info("  - {$customCount} custom predefined orders (unoccupied) would also be deleted");
                }
            }
            if (! $staleOccupiedPredefinedOrders->isEmpty()) {
                $this->info("  - {$staleOccupiedPredefinedOrders->count()} occupied predefined orders without a sale would be set to unoccupied");
            }
            $this->newLine();
            $this->info('Run without --dry-run to actually perform the cleanup');
        } else {
            $this->info('=== CLEANUP COMPLETE ===');
            if (! $chargedSales->isEmpty()) {
                $this->info("  ✓ Deleted {$chargedSales->count()} charged sales and related data");
            }
            if (! $orphanedSales->isEmpty()) {
                $this->info("  ✓ Deleted {$orphanedSales->count()} orphaned sales and related data");
            }
            if (! $orphanedTables->isEmpty()) {
                $this->info("  ✓ Updated {$orphanedTables->count()} tables");
            }
            if (! $customPredefinedOrders->isEmpty()) {
                $this->info("  ✓ Deleted {$customPredefinedOrders->count()} custom predefined orders");
            }
            if (! $invalidTablePredefinedOrders->isEmpty()) {
                $this->info("  ✓ Updated {$invalidTablePredefinedOrders->count()} non-custom predefined orders (table_id set to NULL)");
            }
            if (! empty($duplicateSalesData)) {
                $this->info('  ✓ Cleaned up sales with duplicate table references (kept latest)');
            }
            if (! $unoccupiedPredefinedOrderSales->isEmpty()) {
                $this->info('  ✓ Deleted sales related to unoccupied predefined orders (and custom orders)');
            }
            if (! $staleOccupiedPredefinedOrders->isEmpty()) {
                $this->info("  ✓ Set {$staleOccupiedPredefinedOrders->count()} occupied predefined orders without a sale to unoccupied");
            }
        }

        return self::SUCCESS;
    }

    /**
     * Hours an occupied predefined order must go untouched, with no sale, before it counts as stale.
     */
    protected function staleOccupiedHours(): int
    {
        return max(0, (int) config('data-cleanup.stale_occupied_after_hours', 24));
    }

    /**
     * Non-custom predefined orders marked occupied that no sale points at and that haven't been
     * updated within the grace period. Custom ones without a sale are deleted by their own step.
     *
     * @param  array<int, string>|null  $outletIds
     */
    protected function staleOccupiedPredefinedOrders(?array $outletIds, int $hours): Builder
    {
        return $this->limitToOutlets(
            PredefinedOrder::query()
                ->where('is_occupied', true)
                ->where('is_custom', false)
                ->whereDoesntHave('sales')
                ->where('updated_at', '<', now()->subHours($hours)),
            $outletIds,
        );
    }
}
