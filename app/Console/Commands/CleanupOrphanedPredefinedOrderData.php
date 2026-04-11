<?php

namespace App\Console\Commands;

use App\Models\Sale;
use App\Models\SaleModifier;
use App\Models\SaleModifierOption;
use App\Models\SaleVariant;
use App\Models\SaleVariantOption;
use App\Models\Table;
use App\Models\PredefinedOrder;
use Illuminate\Console\Command;

class CleanupOrphanedPredefinedOrderData extends Command
{
    protected $signature = 'sales:cleanup-orphaned-predefined-orders {--dry-run : Show what would be deleted without actually deleting}';

    protected $description = 'Cleanup charged sales, orphaned sales/tables data, duplicate table references, and invalid predefined orders';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        $this->info('Searching for orphaned and invalid data...');
        $this->newLine();

        // Find sales with charged_at not null (completed/charged sales)
        $chargedSales = Sale::whereNotNull('charged_at')->get();

        // Get all valid predefined order IDs
        $validPredefinedOrderIds = PredefinedOrder::pluck('id')->toArray();

        // Find orphaned sales
        $orphanedSales = Sale::whereNotNull('predefined_order_id')
            ->whereNotIn('predefined_order_id', $validPredefinedOrderIds)
            ->get();

        // Find orphaned tables
        $orphanedTables = Table::whereNotNull('predefined_order_id')
            ->whereNotIn('predefined_order_id', $validPredefinedOrderIds)
            ->get();

        // Find custom predefined orders not attached to any sale
        $customPredefinedOrders = PredefinedOrder::where('is_custom', true)
            ->whereDoesntHave('sales')
            ->get();

        // Find non-custom predefined orders with null or non-existent table_id
        $validTableIds = Table::pluck('id')->toArray();
        $invalidTablePredefinedOrders = PredefinedOrder::where('is_custom', false)
            ->where(function ($query) use ($validTableIds) {
                $query->whereNull('table_id')
                    ->orWhereNotIn('table_id', $validTableIds);
            })
            ->get();

        // Find sales with duplicate table_id
        $duplicateTableSales = Sale::whereNotNull('table_id')
            ->select('table_id')
            ->groupBy('table_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('table_id')
            ->toArray();

        $duplicateSalesData = [];
        foreach ($duplicateTableSales as $tableId) {
            $duplicateSalesData[$tableId] = Sale::where('table_id', $tableId)->get();
        }

        // Check if anything needs cleanup
        if (
            $chargedSales->isEmpty() && $orphanedSales->isEmpty() && $orphanedTables->isEmpty() &&
            $customPredefinedOrders->isEmpty() && $invalidTablePredefinedOrders->isEmpty() &&
            empty($duplicateSalesData)
        ) {
            $this->info('✓ No orphaned or invalid data found. Everything is clean!');
            return self::SUCCESS;
        }

        // Display summary
        $this->warn('=== ORPHANED/INVALID DATA FOUND ===');
        if (!$chargedSales->isEmpty()) {
            $this->warn("Found {$chargedSales->count()} charged sales");
        }
        if (!$orphanedSales->isEmpty()) {
            $this->warn("Found {$orphanedSales->count()} orphaned sales");
        }
        if (!$orphanedTables->isEmpty()) {
            $this->warn("Found {$orphanedTables->count()} orphaned tables");
        }
        if (!$customPredefinedOrders->isEmpty()) {
            $this->warn("Found {$customPredefinedOrders->count()} custom predefined orders without sales");
        }
        if (!$invalidTablePredefinedOrders->isEmpty()) {
            $this->warn("Found {$invalidTablePredefinedOrders->count()} non-custom predefined orders with invalid table_id");
        }
        if (!empty($duplicateSalesData)) {
            $totalDuplicateSales = array_sum(array_map(fn($sales) => $sales->count(), $duplicateSalesData));
            $this->warn("Found {$totalDuplicateSales} sales sharing " . count($duplicateSalesData) . " table(s) (duplicates)");
        }
        $this->newLine();

        // Process charged sales (sales with charged_at not null)
        if (!$chargedSales->isEmpty()) {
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
                    $this->line("  [DRY RUN] Would delete this sale and all related data");
                } else {
                    // Delete the sale (cascade should handle related data)
                    // Disable deleted models tracking to avoid duplicate key errors
                    $sale->deleteWithoutKeeping();
                    $this->line("  ✓ Deleted sale and related data");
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
        if (!$orphanedSales->isEmpty()) {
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
                    $this->line("  [DRY RUN] Would delete this sale and all related data");
                } else {
                    // Delete the sale (cascade should handle related data)
                    // Disable deleted models tracking to avoid duplicate key errors
                    $sale->deleteWithoutKeeping();
                    $this->line("  ✓ Deleted sale and related data");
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
        if (!$orphanedTables->isEmpty()) {
            $this->info('--- Processing Orphaned Tables ---');
            $this->newLine();

            foreach ($orphanedTables as $table) {
                $this->info("Table ID: {$table->id}");
                $this->line("  - Table Name: {$table->name}");
                $this->line("  - Predefined Order ID (missing): {$table->predefined_order_id}");
                $this->line("  - Outlet ID: {$table->outlet_id}");
                $this->line("  - Created at: {$table->created_at}");

                if ($dryRun) {
                    $this->line("  [DRY RUN] Would set predefined_order_id to NULL");
                } else {
                    // Set predefined_order_id to NULL instead of deleting the table
                    $table->predefined_order_id = null;
                    $table->save();
                    $this->line("  ✓ Set predefined_order_id to NULL");
                }

                $this->newLine();
            }

            $this->info('Tables Summary:');
            $this->line("  - Total Tables updated: {$orphanedTables->count()}");
            $this->newLine();
        }

        // Process custom predefined orders not attached to any sale
        if (!$customPredefinedOrders->isEmpty()) {
            $this->info('--- Processing Custom Predefined Orders Not Attached to Any Sale ---');
            $this->newLine();

            foreach ($customPredefinedOrders as $predefinedOrder) {
                $this->info("Predefined Order ID: {$predefinedOrder->id}");
                $this->line("  - Is Custom: true");
                $this->line("  - Outlet ID: {$predefinedOrder->outlet_id}");
                $this->line("  - Created at: {$predefinedOrder->created_at}");

                if ($dryRun) {
                    $this->line("  [DRY RUN] Would delete this predefined order");
                } else {
                    $predefinedOrder->deleteWithoutKeeping();
                    $this->line("  ✓ Deleted predefined order");
                }

                $this->newLine();
            }

            $this->info('Custom Predefined Orders Summary:');
            $this->line("  - Total: {$customPredefinedOrders->count()}");
            $this->newLine();
        }

        // Process non-custom predefined orders with null or non-existent table_id
        if (!$invalidTablePredefinedOrders->isEmpty()) {
            $this->info('--- Processing Non-Custom Predefined Orders with Invalid Table ---');
            $this->newLine();

            foreach ($invalidTablePredefinedOrders as $predefinedOrder) {
                $this->info("Predefined Order ID: {$predefinedOrder->id}");
                $this->line("  - Table ID: " . ($predefinedOrder->table_id ?? 'NULL'));
                $this->line("  - Is Custom: false");
                $this->line("  - Outlet ID: {$predefinedOrder->outlet_id}");
                $this->line("  - Created at: {$predefinedOrder->created_at}");

                if ($dryRun) {
                    $this->line("  [DRY RUN] Would delete this predefined order");
                } else {
                    $predefinedOrder->deleteWithoutKeeping();
                    $this->line("  ✓ Deleted predefined order");
                }

                $this->newLine();
            }

            $this->info('Invalid Table Predefined Orders Summary:');
            $this->line("  - Total: {$invalidTablePredefinedOrders->count()}");
            $this->newLine();
        }

        // Process sales with duplicate table_id
        if (!empty($duplicateSalesData)) {
            $this->info('--- Processing Sales with Duplicate Table References ---');
            $this->newLine();

            $totalSalesDeleted = 0;
            $totalSalesNullified = 0;

            foreach ($duplicateSalesData as $tableId => $duplicateSales) {
                $this->info("Table ID: {$tableId} - {$duplicateSales->count()} sales referencing it");

                // Get the actual table
                $table = Table::find($tableId);

                if (!$table) {
                    $this->line("  - Table not found, will handle all sales");

                    foreach ($duplicateSales as $sale) {
                        $this->line("    Sale ID: {$sale->id} - Created: {$sale->created_at}");

                        if ($dryRun) {
                            $this->line("      [DRY RUN] Would delete this sale and all related data");
                        } else {
                            $sale->deleteWithoutKeeping();
                            $totalSalesDeleted++;
                            $this->line("      ✓ Deleted sale and related data");
                        }
                    }
                } else {
                    $this->line("  - Table exists (Status: {$table->status}, Sale ID: " . ($table->sale_id ?? 'NULL') . ")");

                    foreach ($duplicateSales as $sale) {
                        $isCorrectSale = $table->sale_id === $sale->id;

                        $this->line("    Sale ID: {$sale->id} - Created: {$sale->created_at}" .
                            ($isCorrectSale ? " [CORRECT - Table points to this]" : ""));

                        if ($isCorrectSale) {
                            $this->line("      → Keeping this sale (table.sale_id matches)");
                        } else {
                            if ($dryRun) {
                                $this->line("      [DRY RUN] Would delete this sale and all related data");
                            } else {
                                $sale->deleteWithoutKeeping();
                                $totalSalesDeleted++;
                                $this->line("      ✓ Deleted sale and related data");
                            }
                        }
                    }
                }

                $this->newLine();
            }

            $this->info('Duplicate Table Sales Summary:');
            $this->line("  - Tables with duplicates: " . count($duplicateSalesData));
            $this->line("  - Sales deleted: {$totalSalesDeleted}");
            if ($totalSalesNullified > 0) {
                $this->line("  - Sales nullified: {$totalSalesNullified}");
            }
            $this->newLine();
        }

        // Final summary
        $this->newLine();
        if ($dryRun) {
            $this->warn('=== DRY RUN COMPLETE ===');
            $this->info('Summary of what would be cleaned up:');
            if (!$chargedSales->isEmpty()) {
                $this->info("  - {$chargedSales->count()} charged sales (and all related data) would be deleted");
            }
            if (!$orphanedSales->isEmpty()) {
                $this->info("  - {$orphanedSales->count()} orphaned sales (and all related data) would be deleted");
            }
            if (!$orphanedTables->isEmpty()) {
                $this->info("  - {$orphanedTables->count()} tables would have predefined_order_id set to NULL");
            }
            if (!$customPredefinedOrders->isEmpty()) {
                $this->info("  - {$customPredefinedOrders->count()} custom predefined orders would be deleted");
            }
            if (!$invalidTablePredefinedOrders->isEmpty()) {
                $this->info("  - {$invalidTablePredefinedOrders->count()} non-custom predefined orders with invalid table_id would be deleted");
            }
            if (!empty($duplicateSalesData)) {
                $totalDuplicates = array_sum(array_map(fn($sales) => $sales->count() - 1, $duplicateSalesData));
                $this->info("  - {$totalDuplicates} duplicate table reference sales would be deleted");
            }
            $this->newLine();
            $this->info('Run without --dry-run to actually perform the cleanup');
        } else {
            $this->info('=== CLEANUP COMPLETE ===');
            if (!$chargedSales->isEmpty()) {
                $this->info("  ✓ Deleted {$chargedSales->count()} charged sales and related data");
            }
            if (!$orphanedSales->isEmpty()) {
                $this->info("  ✓ Deleted {$orphanedSales->count()} orphaned sales and related data");
            }
            if (!$orphanedTables->isEmpty()) {
                $this->info("  ✓ Updated {$orphanedTables->count()} tables");
            }
            if (!$customPredefinedOrders->isEmpty()) {
                $this->info("  ✓ Deleted {$customPredefinedOrders->count()} custom predefined orders");
            }
            if (!$invalidTablePredefinedOrders->isEmpty()) {
                $this->info("  ✓ Deleted {$invalidTablePredefinedOrders->count()} non-custom predefined orders with invalid table_id");
            }
            if (!empty($duplicateSalesData)) {
                $this->info("  ✓ Cleaned up sales with duplicate table references");
            }
        }

        return self::SUCCESS;
    }
}
