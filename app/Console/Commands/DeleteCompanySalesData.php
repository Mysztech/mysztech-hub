<?php

namespace App\Console\Commands;

use App\Models\CashManagement;
use App\Models\Company;
use App\Models\DeletedSaleItem;
use App\Models\DiscountSaleItem;
use App\Models\Outlet;
use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleItemTax;
use App\Models\SaleModifier;
use App\Models\SaleModifierOption;
use App\Models\SaleVariant;
use App\Models\SaleVariantOption;
use App\Models\Shift;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DeleteCompanySalesData extends Command
{
    protected $signature = 'company:delete-sales-data 
                            {company_id : The ID of the company to delete sales data for}
                            {--dry-run : Show what would be deleted without actually deleting}
                            {--force : Skip confirmation prompt}';

    protected $description = 'Delete all sale and receipt data (and related models) for a specific company';

    public function handle(): int
    {
        $companyId = $this->argument('company_id');
        $dryRun = $this->option('dry-run');
        $force = $this->option('force');

        // Verify the company exists
        $company = Company::find($companyId);
        if (!$company) {
            $this->error("Company with ID '{$companyId}' not found.");
            return self::FAILURE;
        }

        $this->info("Company: {$company->name} (ID: {$company->id})");
        $this->newLine();

        // Get outlet IDs for this company
        $outletIds = Outlet::where('company_id', $companyId)->pluck('id')->toArray();

        if (empty($outletIds)) {
            $this->warn('No outlets found for this company. Nothing to delete.');
            return self::SUCCESS;
        }

        $this->info("Found " . count($outletIds) . " outlet(s) for this company.");
        $this->newLine();

        // Count records to be deleted
        $counts = $this->countRecords($companyId, $outletIds);
        $this->displayCounts($counts);

        if ($dryRun) {
            $this->newLine();
            $this->info('=== DRY RUN - No data was deleted ===');
            $this->info('Run without --dry-run to actually delete the data.');
            return self::SUCCESS;
        }

        // Confirmation prompt
        if (!$force) {
            $this->newLine();
            $this->warn('⚠️  WARNING: This action is IRREVERSIBLE!');
            if (!$this->confirm('Are you sure you want to delete all this data?', false)) {
                $this->info('Operation cancelled.');
                return self::SUCCESS;
            }
        }

        $this->newLine();
        $this->info('Starting deletion process...');
        $this->newLine();

        try {
            DB::beginTransaction();

            $deleted = $this->deleteRecords($companyId, $outletIds);

            DB::commit();

            $this->newLine();
            $this->info('=== DELETION COMPLETE ===');
            $this->displayDeletedCounts($deleted);

            return self::SUCCESS;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('An error occurred during deletion: ' . $e->getMessage());
            $this->error('All changes have been rolled back.');
            return self::FAILURE;
        }
    }

    /**
     * Check if a table exists in the database
     */
    private function tableExists(string $table): bool
    {
        return Schema::hasTable($table);
    }

    /**
     * Count all records that would be deleted
     */
    private function countRecords(string $companyId, array $outletIds): array
    {
        // Get sale IDs for counting related records
        $saleIds = $this->tableExists('sales') 
            ? Sale::whereIn('outlet_id', $outletIds)->pluck('id')->toArray() 
            : [];
        $saleItemIds = $this->tableExists('sale_items') 
            ? SaleItem::whereIn('sale_id', $saleIds)->pluck('id')->toArray() 
            : [];
        $saleModifierIds = $this->tableExists('sale_modifiers') 
            ? SaleModifier::whereIn('sale_item_id', $saleItemIds)->pluck('id')->toArray() 
            : [];
        $saleVariantIds = $this->tableExists('sale_variants') 
            ? SaleVariant::whereIn('sale_item_id', $saleItemIds)->pluck('id')->toArray() 
            : [];
        $saleVariantOptionIds = $this->tableExists('sale_variants') && $this->tableExists('sale_variant_options')
            ? SaleVariantOption::whereIn('id', SaleVariant::whereIn('sale_item_id', $saleItemIds)->pluck('sale_variant_option_id'))->pluck('id')->toArray() 
            : [];

        // Get receipt IDs for counting related records
        $receiptIds = $this->tableExists('receipts') 
            ? Receipt::whereIn('outlet_id', $outletIds)->pluck('id')->toArray() 
            : [];

        // Get shift IDs for counting related records
        $shiftIds = $this->tableExists('shifts') 
            ? Shift::whereIn('outlet_id', $outletIds)->pluck('id')->toArray() 
            : [];

        return [
            'sales' => count($saleIds),
            'sale_items' => count($saleItemIds),
            'sale_item_taxes' => $this->tableExists('sale_item_tax') 
                ? SaleItemTax::whereIn('sale_item_id', $saleItemIds)->count() 
                : 0,
            'discount_sale_items' => $this->tableExists('discount_sale_item') 
                ? DiscountSaleItem::whereIn('sale_item_id', $saleItemIds)->count() 
                : 0,
            'sale_modifiers' => count($saleModifierIds),
            'sale_modifier_options' => $this->tableExists('sale_modifier_options') 
                ? SaleModifierOption::whereIn('sale_modifier_id', $saleModifierIds)->count() 
                : 0,
            'sale_variants' => count($saleVariantIds),
            'sale_variant_options' => count($saleVariantOptionIds),
            'receipts' => count($receiptIds),
            'receipt_items' => $this->tableExists('receipt_items') 
                ? ReceiptItem::whereIn('receipt_id', $receiptIds)->count() 
                : 0,
            'shifts' => count($shiftIds),
            'cash_managements' => $this->tableExists('cash_managements') 
                ? CashManagement::whereIn('shift_id', $shiftIds)->count() 
                : 0,
            'deleted_sale_items' => $this->tableExists('deleted_sale_items') 
                ? DeletedSaleItem::where('company_id', $companyId)->count() 
                : 0,
        ];
    }

    /**
     * Display the counts of records to be deleted
     */
    private function displayCounts(array $counts): void
    {
        $this->info('Records to be deleted:');
        $this->table(
            ['Model', 'Count'],
            [
                ['Sales', $counts['sales']],
                ['Sale Items', $counts['sale_items']],
                ['Sale Item Taxes', $counts['sale_item_taxes']],
                ['Discount Sale Items', $counts['discount_sale_items']],
                ['Sale Modifiers', $counts['sale_modifiers']],
                ['Sale Modifier Options', $counts['sale_modifier_options']],
                ['Sale Variants', $counts['sale_variants']],
                ['Sale Variant Options', $counts['sale_variant_options']],
                ['Receipts', $counts['receipts']],
                ['Receipt Items', $counts['receipt_items']],
                ['Shifts', $counts['shifts']],
                ['Cash Managements', $counts['cash_managements']],
                ['Deleted Sale Items', $counts['deleted_sale_items']],
            ]
        );
    }

    /**
     * Delete all records for the company
     */
    private function deleteRecords(string $companyId, array $outletIds): array
    {
        $deleted = [];

        // Get IDs first for deletion in correct order
        $saleIds = $this->tableExists('sales') 
            ? Sale::whereIn('outlet_id', $outletIds)->pluck('id')->toArray() 
            : [];
        $saleItemIds = $this->tableExists('sale_items') 
            ? SaleItem::whereIn('sale_id', $saleIds)->pluck('id')->toArray() 
            : [];
        $saleModifierIds = $this->tableExists('sale_modifiers') 
            ? SaleModifier::whereIn('sale_item_id', $saleItemIds)->pluck('id')->toArray() 
            : [];
        $saleVariantOptionIds = $this->tableExists('sale_variants') 
            ? SaleVariant::whereIn('sale_item_id', $saleItemIds)->pluck('sale_variant_option_id')->toArray() 
            : [];
        $receiptIds = $this->tableExists('receipts') 
            ? Receipt::whereIn('outlet_id', $outletIds)->pluck('id')->toArray() 
            : [];
        $shiftIds = $this->tableExists('shifts') 
            ? Shift::whereIn('outlet_id', $outletIds)->pluck('id')->toArray() 
            : [];

        // Delete in order (children first, then parents)
        
        // 1. Sale Modifier Options (depends on Sale Modifiers)
        if ($this->tableExists('sale_modifier_options')) {
            $this->info('Deleting Sale Modifier Options...');
            $deleted['sale_modifier_options'] = SaleModifierOption::whereIn('sale_modifier_id', $saleModifierIds)->delete();
        } else {
            $this->warn('Table sale_modifier_options does not exist, skipping...');
            $deleted['sale_modifier_options'] = 0;
        }

        // 2. Sale Modifiers (depends on Sale Items)
        if ($this->tableExists('sale_modifiers')) {
            $this->info('Deleting Sale Modifiers...');
            $deleted['sale_modifiers'] = SaleModifier::whereIn('sale_item_id', $saleItemIds)->delete();
        } else {
            $this->warn('Table sale_modifiers does not exist, skipping...');
            $deleted['sale_modifiers'] = 0;
        }

        // 3. Sale Variants (depends on Sale Items)
        if ($this->tableExists('sale_variants')) {
            $this->info('Deleting Sale Variants...');
            $deleted['sale_variants'] = SaleVariant::whereIn('sale_item_id', $saleItemIds)->delete();
        } else {
            $this->warn('Table sale_variants does not exist, skipping...');
            $deleted['sale_variants'] = 0;
        }

        // 4. Sale Variant Options (orphaned after sale_variants deletion)
        if ($this->tableExists('sale_variant_options')) {
            $this->info('Deleting Sale Variant Options...');
            $deleted['sale_variant_options'] = SaleVariantOption::whereIn('id', $saleVariantOptionIds)->delete();
        } else {
            $this->warn('Table sale_variant_options does not exist, skipping...');
            $deleted['sale_variant_options'] = 0;
        }

        // 5. Sale Item Taxes (depends on Sale Items)
        if ($this->tableExists('sale_item_tax')) {
            $this->info('Deleting Sale Item Taxes...');
            $deleted['sale_item_taxes'] = SaleItemTax::whereIn('sale_item_id', $saleItemIds)->delete();
        } else {
            $this->warn('Table sale_item_tax does not exist, skipping...');
            $deleted['sale_item_taxes'] = 0;
        }

        // 6. Discount Sale Items (depends on Sale Items)
        if ($this->tableExists('discount_sale_item')) {
            $this->info('Deleting Discount Sale Items...');
            $deleted['discount_sale_items'] = DiscountSaleItem::whereIn('sale_item_id', $saleItemIds)->delete();
        } else {
            $this->warn('Table discount_sale_item does not exist, skipping...');
            $deleted['discount_sale_items'] = 0;
        }

        // 7. Sale Items (depends on Sales)
        if ($this->tableExists('sale_items')) {
            $this->info('Deleting Sale Items...');
            $deleted['sale_items'] = SaleItem::whereIn('sale_id', $saleIds)->delete();
        } else {
            $this->warn('Table sale_items does not exist, skipping...');
            $deleted['sale_items'] = 0;
        }

        // 8. Sales
        if ($this->tableExists('sales')) {
            $this->info('Deleting Sales...');
            $deleted['sales'] = Sale::whereIn('outlet_id', $outletIds)->delete();
        } else {
            $this->warn('Table sales does not exist, skipping...');
            $deleted['sales'] = 0;
        }

        // 9. Receipt Items (depends on Receipts)
        if ($this->tableExists('receipt_items')) {
            $this->info('Deleting Receipt Items...');
            $deleted['receipt_items'] = ReceiptItem::whereIn('receipt_id', $receiptIds)->delete();
        } else {
            $this->warn('Table receipt_items does not exist, skipping...');
            $deleted['receipt_items'] = 0;
        }

        // 10. Receipts
        if ($this->tableExists('receipts')) {
            $this->info('Deleting Receipts...');
            $deleted['receipts'] = Receipt::whereIn('outlet_id', $outletIds)->delete();
        } else {
            $this->warn('Table receipts does not exist, skipping...');
            $deleted['receipts'] = 0;
        }

        // 11. Cash Managements (depends on Shifts)
        if ($this->tableExists('cash_managements')) {
            $this->info('Deleting Cash Managements...');
            $deleted['cash_managements'] = CashManagement::whereIn('shift_id', $shiftIds)->delete();
        } else {
            $this->warn('Table cash_managements does not exist, skipping...');
            $deleted['cash_managements'] = 0;
        }

        // 12. Shifts
        if ($this->tableExists('shifts')) {
            $this->info('Deleting Shifts...');
            $deleted['shifts'] = Shift::whereIn('outlet_id', $outletIds)->delete();
        } else {
            $this->warn('Table shifts does not exist, skipping...');
            $deleted['shifts'] = 0;
        }

        // 13. Deleted Sale Items (has direct company_id)
        if ($this->tableExists('deleted_sale_items')) {
            $this->info('Deleting Deleted Sale Items...');
            $deleted['deleted_sale_items'] = DeletedSaleItem::where('company_id', $companyId)->delete();
        } else {
            $this->warn('Table deleted_sale_items does not exist, skipping...');
            $deleted['deleted_sale_items'] = 0;
        }

        return $deleted;
    }

    /**
     * Display the counts of deleted records
     */
    private function displayDeletedCounts(array $deleted): void
    {
        $this->info('Deleted records:');
        $this->table(
            ['Model', 'Deleted'],
            [
                ['Sales', $deleted['sales'] ?? 0],
                ['Sale Items', $deleted['sale_items'] ?? 0],
                ['Sale Item Taxes', $deleted['sale_item_taxes'] ?? 0],
                ['Discount Sale Items', $deleted['discount_sale_items'] ?? 0],
                ['Sale Modifiers', $deleted['sale_modifiers'] ?? 0],
                ['Sale Modifier Options', $deleted['sale_modifier_options'] ?? 0],
                ['Sale Variants', $deleted['sale_variants'] ?? 0],
                ['Sale Variant Options', $deleted['sale_variant_options'] ?? 0],
                ['Receipts', $deleted['receipts'] ?? 0],
                ['Receipt Items', $deleted['receipt_items'] ?? 0],
                ['Shifts', $deleted['shifts'] ?? 0],
                ['Cash Managements', $deleted['cash_managements'] ?? 0],
                ['Deleted Sale Items', $deleted['deleted_sale_items'] ?? 0],
            ]
        );
    }
}
