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

    protected $description = 'Cleanup sales and tables data where predefined_order_id no longer exists in predefined_orders table';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        $this->info('Searching for orphaned sales and tables data...');
        $this->newLine();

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

        if ($orphanedSales->isEmpty() && $orphanedTables->isEmpty()) {
            $this->info('✓ No orphaned data found. Everything is clean!');
            return self::SUCCESS;
        }

        // Display summary
        $this->warn('=== ORPHANED DATA FOUND ===');
        if (!$orphanedSales->isEmpty()) {
            $this->warn("Found {$orphanedSales->count()} orphaned sales");
        }
        if (!$orphanedTables->isEmpty()) {
            $this->warn("Found {$orphanedTables->count()} orphaned tables");
        }
        $this->newLine();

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
                    Sale::withoutKeepingDeletedModels(function () use ($sale) {
                        $sale->delete();
                    });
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

        // Final summary
        $this->newLine();
        if ($dryRun) {
            $this->warn('=== DRY RUN COMPLETE ===');
            $this->info('Summary of what would be cleaned up:');
            if (!$orphanedSales->isEmpty()) {
                $this->info("  - {$orphanedSales->count()} sales (and all related data) would be deleted");
            }
            if (!$orphanedTables->isEmpty()) {
                $this->info("  - {$orphanedTables->count()} tables would have predefined_order_id set to NULL");
            }
            $this->newLine();
            $this->info('Run without --dry-run to actually perform the cleanup');
        } else {
            $this->info('=== CLEANUP COMPLETE ===');
            if (!$orphanedSales->isEmpty()) {
                $this->info("  ✓ Deleted {$orphanedSales->count()} orphaned sales and related data");
            }
            if (!$orphanedTables->isEmpty()) {
                $this->info("  ✓ Updated {$orphanedTables->count()} tables");
            }
        }

        return self::SUCCESS;
    }
}
