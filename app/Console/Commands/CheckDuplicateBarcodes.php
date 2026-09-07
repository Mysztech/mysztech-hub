<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\Item;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckDuplicateBarcodes extends Command
{
    protected $signature = 'barcode:check-duplicates 
                            {--company= : Check barcodes for a specific company ID}';

    protected $description = 'Check for duplicate barcodes within each company (including variant barcodes)';

    private $duplicatesFound = [];
    private $totalDuplicates = 0;

    public function handle(): int
    {
        $companyId = $this->option('company');

        $this->info('Checking for duplicate barcodes...');
        $this->newLine();

        // Get companies to check
        $companies = $companyId
            ? Company::where('id', $companyId)->get()
            : Company::all();

        if ($companies->isEmpty()) {
            $this->error('No companies found.');
            return self::FAILURE;
        }

        $this->info("Checking " . $companies->count() . " compan" . ($companies->count() > 1 ? "ies" : "y") . "...");
        $this->newLine();

        foreach ($companies as $company) {
            $this->checkCompanyBarcodes($company);
        }

        // Display summary
        $this->newLine();
        $this->displaySummary();

        return self::SUCCESS;
    }

    private function checkCompanyBarcodes(Company $company): void
    {
        $this->info("Checking company: {$company->name} (ID: {$company->id})");

        // Get all outlet IDs for the company
        $outletIds = $company->outlets()->pluck('id')->toArray();

        if (empty($outletIds)) {
            $this->line("  No outlets found for this company. Skipping...");
            $this->newLine();
            return;
        }

        // Find duplicate direct barcodes
        $duplicateDirectBarcodes = $this->findDuplicateDirectBarcodes($outletIds);

        // Find duplicate variant barcodes
        $duplicateVariantBarcodes = $this->findDuplicateVariantBarcodes($outletIds);

        // Merge and display results
        $allDuplicates = $this->mergeDuplicates($duplicateDirectBarcodes, $duplicateVariantBarcodes);

        if (empty($allDuplicates)) {
            $this->line("  ✓ No duplicate barcodes found");
        } else {
            $this->error("  ✗ Found " . count($allDuplicates) . " duplicate barcode(s)");
            $this->displayDuplicates($company, $allDuplicates);

            $this->duplicatesFound[$company->id] = [
                'company_name' => $company->name,
                'duplicates' => $allDuplicates
            ];
            $this->totalDuplicates += count($allDuplicates);
        }

        $this->newLine();
    }

    private function findDuplicateDirectBarcodes(array $outletIds): array
    {
        $duplicates = DB::table('items')
            ->join('item_outlet', 'items.id', '=', 'item_outlet.item_id')
            ->whereIn('item_outlet.outlet_id', $outletIds)
            ->whereNotNull('items.barcode')
            ->where('items.barcode', '!=', '')
            ->select(
                'items.barcode',
                DB::raw('COUNT(DISTINCT items.id) as item_count'),
                // GROUP_CONCAT is MySQL-only; PostgreSQL's equivalent is
                // STRING_AGG, which requires its argument to be text (items.id
                // is a ULID char column already, but cast defensively).
                DB::raw("STRING_AGG(DISTINCT items.id::text, ',') as item_ids"),
                DB::raw("STRING_AGG(DISTINCT items.name, ',') as item_names")
            )
            ->groupBy('items.barcode')
            // PostgreSQL, unlike MySQL, will not let HAVING reference a
            // SELECT-list alias — it must repeat the aggregate expression.
            ->havingRaw('COUNT(DISTINCT items.id) > 1')
            ->get();

        $result = [];
        foreach ($duplicates as $duplicate) {
            $result[$duplicate->barcode] = [
                'type' => 'direct',
                'count' => $duplicate->item_count,
                'item_ids' => explode(',', $duplicate->item_ids),
                'item_names' => explode(',', $duplicate->item_names),
                'locations' => []
            ];
        }

        return $result;
    }

    private function findDuplicateVariantBarcodes(array $outletIds): array
    {
        // Get all items with variants in the company
        $itemsWithVariants = DB::table('items')
            ->join('item_outlet', 'items.id', '=', 'item_outlet.item_id')
            ->whereIn('item_outlet.outlet_id', $outletIds)
            ->whereNotNull('items.variant_option_json')
            // PostgreSQL's json type has no <> operator; cast to text. Note
            // MySQL's native json column can never actually hold '' (it must
            // be valid JSON), so this comparison was already an effective
            // no-op there — this keeps that same behaviour rather than
            // silently introducing a real filter.
            ->whereRaw("items.variant_option_json::text != ''")
            ->select('items.id', 'items.name', 'items.variant_option_json', 'items.barcode')
            ->get();

        $barcodeMap = [];

        // Extract barcodes from variant_option_json
        foreach ($itemsWithVariants as $item) {
            $variants = json_decode($item->variant_option_json, true);

            if (is_array($variants)) {
                foreach ($variants as $variant) {
                    if (isset($variant['barcode']) && !empty($variant['barcode'])) {
                        $barcode = $variant['barcode'];
                        $variantName = $variant['name'] ?? 'Unknown Variant';

                        if (!isset($barcodeMap[$barcode])) {
                            $barcodeMap[$barcode] = [];
                        }

                        $barcodeMap[$barcode][] = [
                            'item_id' => $item->id,
                            'item_name' => $item->name,
                            'variant_name' => $variantName
                        ];
                    }
                }
            }

            // Also check if the main item barcode conflicts with variant barcodes
            if (!empty($item->barcode)) {
                if (!isset($barcodeMap[$item->barcode])) {
                    $barcodeMap[$item->barcode] = [];
                }

                $barcodeMap[$item->barcode][] = [
                    'item_id' => $item->id,
                    'item_name' => $item->name,
                    'variant_name' => null
                ];
            }
        }

        // Filter for duplicates
        $result = [];
        foreach ($barcodeMap as $barcode => $occurrences) {
            if (count($occurrences) > 1) {
                $result[$barcode] = [
                    'type' => 'variant',
                    'count' => count($occurrences),
                    'locations' => $occurrences
                ];
            }
        }

        return $result;
    }

    private function mergeDuplicates(array $directDuplicates, array $variantDuplicates): array
    {
        $merged = $directDuplicates;

        foreach ($variantDuplicates as $barcode => $data) {
            if (isset($merged[$barcode])) {
                // Merge the occurrences
                $merged[$barcode]['type'] = 'mixed';
                $merged[$barcode]['locations'] = array_merge(
                    $merged[$barcode]['locations'],
                    $data['locations']
                );
                $merged[$barcode]['count'] = count($merged[$barcode]['locations']);
            } else {
                $merged[$barcode] = $data;
            }
        }

        return $merged;
    }

    private function displayDuplicates(Company $company, array $duplicates): void
    {
        foreach ($duplicates as $barcode => $data) {
            $this->newLine();
            $this->line("    Barcode: <fg=yellow>{$barcode}</>");
            $this->line("    Type: <fg=cyan>{$data['type']}</>");
            $this->line("    Occurrences: <fg=red>{$data['count']}</>");

            if ($data['type'] === 'direct' && !empty($data['item_names'])) {
                $this->line("    Items:");
                foreach ($data['item_ids'] as $index => $itemId) {
                    $itemName = $data['item_names'][$index] ?? 'Unknown';
                    $this->line("      - ID: {$itemId}, Name: {$itemName}");
                }
            } elseif (!empty($data['locations'])) {
                $this->line("    Locations:");
                foreach ($data['locations'] as $location) {
                    $variantInfo = $location['variant_name']
                        ? " (Variant: {$location['variant_name']})"
                        : " (Main Item)";
                    $this->line("      - ID: {$location['item_id']}, Name: {$location['item_name']}{$variantInfo}");
                }
            }
        }
    }

    private function displaySummary(): void
    {
        $this->info('═══════════════════════════════════════════════════════');
        $this->info('                    SUMMARY                            ');
        $this->info('═══════════════════════════════════════════════════════');

        if ($this->totalDuplicates === 0) {
            $this->info('✓ No duplicate barcodes found across all companies!');
        } else {
            $this->error("✗ Found {$this->totalDuplicates} duplicate barcode(s) across " . count($this->duplicatesFound) . " compan" . (count($this->duplicatesFound) > 1 ? "ies" : "y"));
            $this->newLine();

            foreach ($this->duplicatesFound as $companyId => $data) {
                $this->line("  • {$data['company_name']}: " . count($data['duplicates']) . " duplicate(s)");
            }

            $this->newLine();
            $this->warn('ACTION REQUIRED: Please review and fix the duplicate barcodes listed above.');
        }
    }
}
