<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class GenerateImportTemplate extends Command
{
    protected $signature = 'generate:import-template';

    protected $description = 'Generate Excel template for item import';

    public function handle()
    {
        $spreadsheet = new Spreadsheet;

        // ------------------------------------------------------------
        // Helpers
        // ------------------------------------------------------------
        $applySectionTitle = function ($sheet, string $cell, string $text, string $mergeToCol = 'H', string $rgb = 'E2EFDA') {
            $sheet->setCellValue($cell, $text);
            $sheet->getStyle($cell)->getFont()->setBold(true)->setSize(12);
            $sheet->getStyle($cell)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($rgb);

            $row = (int) preg_replace('/\D/', '', $cell);
            $sheet->mergeCells("A{$row}:{$mergeToCol}{$row}");
        };

        $applyTableHeaderStyle = function ($sheet, string $range) {
            $sheet->getStyle($range)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('4472C4');
            $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        };

        // No borders (no outlines). Keep wrap + vertical alignment only.
        $applyTableBodyStyle = function ($sheet, string $range) {
            $sheet->getStyle($range)->getAlignment()->setWrapText(true);
            $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
        };

        $autoSizeCols = function ($sheet, string $fromCol, string $toCol) {
            foreach (range($fromCol, $toCol) as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
        };

        // ============================================================
        // SHEET 1: Instructions
        // ============================================================
        $instructionsSheet = $spreadsheet->getActiveSheet();
        $instructionsSheet->setTitle('Instructions');

        $instructionsSheet->setCellValue('A1', 'Item Import Template - Instructions');
        $instructionsSheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $instructionsSheet->mergeCells('A1:H1');

        $row = 3;
        $instructionsSheet->setCellValue("A{$row}", 'OVERVIEW');
        $instructionsSheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(12);
        $row++;

        $instructionsSheet->setCellValue("A{$row}", 'This template supports: (1) simple items, (2) items with variants, (3) items with modifiers, and (4) items sold by weight. Fill in the "Import Data" sheet, save it as CSV UTF-8 (File > Save As), then upload the CSV under Items > Import Items.');
        $instructionsSheet->mergeCells("A{$row}:H{$row}");
        $row += 2;

        $instructionsSheet->setCellValue("A{$row}", 'COLUMN DESCRIPTIONS');
        $instructionsSheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(12);
        $row++;

        // Tracking Enabled removed. Keep Enable Inventory only.
        $columns = [
            ['Item Name', 'REQUIRED', 'Base item name. REQUIRED on every row: repeat the same Item Name on each variant row.'],
            ['Category', 'Optional', 'Category name (auto-created if not exists).'],
            ['Barcode', 'Optional', 'Item barcode (treated as TEXT to prevent scientific notation / rounding).'],
            ['SKU', 'Optional', 'Stock Keeping Unit (treated as TEXT). Used for duplicate detection.'],
            ['Selling Price', 'Optional*', 'Required for simple items. Leave empty for items with variants (use Variant Price instead).'],
            ['Cost Price', 'Optional', 'Cost price (simple items). For variants, use Variant Cost instead.'],
            ['Sold By', 'Optional', '1 = By Item (default). 2 = By Weight (kg/gram).'],
            ['Description', 'Optional', 'Item description.'],
            ['Variant Name', 'Optional', 'Variant label (e.g., "Small", "Medium", "Red - M"). Required when a variant price, cost, SKU or barcode is given.'],
            ['Variant Price', 'Optional', 'Selling price for the variant row.'],
            ['Variant Cost', 'Optional', 'Cost for the variant row.'],
            ['Variant SKU', 'Optional', 'Variant SKU (treated as TEXT).'],
            ['Variant Barcode', 'Optional', 'Variant barcode (treated as TEXT).'],
            ['Outlets', 'Optional', 'Pipe-separated outlet names (e.g., "Main|Branch 1"), or "All Outlets". Every name must match an outlet you own.'],
            ['Taxes', 'Optional', 'Pipe-separated tax names (must already exist and be assigned to an outlet).'],
            ['Modifiers', 'Optional', 'Pipe-separated modifier group names (must already exist in the system).'],
            ['Required Modifier Num', 'Optional', 'How many modifier groups must be selected (e.g., 1 or 2).'],
            ['Enable Inventory', 'Optional', '0 = No, 1 = Yes. Use for stock/inventory tracking and audit.'],
        ];

        $instructionsSheet->setCellValue("A{$row}", 'Column');
        $instructionsSheet->setCellValue("B{$row}", 'Required');
        $instructionsSheet->setCellValue("C{$row}", 'Description');
        $instructionsSheet->getStyle("A{$row}:C{$row}")->getFont()->setBold(true);
        $instructionsSheet->getStyle("A{$row}:C{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('4472C4');
        $instructionsSheet->getStyle("A{$row}:C{$row}")->getFont()->getColor()->setRGB('FFFFFF');
        $row++;

        foreach ($columns as $col) {
            $instructionsSheet->setCellValue("A{$row}", $col[0]);
            $instructionsSheet->setCellValue("B{$row}", $col[1]);
            $instructionsSheet->setCellValue("C{$row}", $col[2]);
            $row++;
        }

        $row += 2;
        $instructionsSheet->setCellValue("A{$row}", 'IMPORTANT NOTES');
        $instructionsSheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(12);
        $row++;

        $notes = [
            '✅ Category: Auto-created if not exists.',
            '❌ Outlets, Taxes & Modifiers: Must exist in the system before import. A row that names one that does not exist FAILS (nothing from that row is saved) and the reason is listed under Import History.',
            '⚠️ Variants: One row per variant (Variant Name/Price/Cost filled), repeating the Item Name on every row. A parent row without a variant is optional. A variant row adds or updates that variant; it never removes the other variants of that item.',
            '⚠️ Duplicate Detection: an existing item is matched by SKU, then Barcode, then Item Name (within your company). It is only UPDATED if you tick "Update existing items" in the import window; otherwise its rows are rejected. Empty cells never overwrite existing values.',
            '⚠️ Barcodes/SKUs are formatted as TEXT to prevent 9.55E+12 and preserve leading zeros.',
            '⚠️ Upload as CSV: save the Import Data sheet as CSV UTF-8. Imported items are not pushed to POS devices in real time - tap Sync on each device.',
        ];

        foreach ($notes as $note) {
            $instructionsSheet->setCellValue("A{$row}", $note);
            $instructionsSheet->mergeCells("A{$row}:H{$row}");
            $row++;
        }

        $instructionsSheet->getColumnDimension('A')->setWidth(28);
        $instructionsSheet->getColumnDimension('B')->setWidth(16);
        $instructionsSheet->getColumnDimension('C')->setWidth(85);
        $instructionsSheet->freezePane('A3');

        // ============================================================
        // SHEET 2: Examples
        // ============================================================
        $examplesSheet = $spreadsheet->createSheet();
        $examplesSheet->setTitle('Examples');

        $examplesSheet->setCellValue('A1', 'EXAMPLE SCENARIOS (Copy & Paste into "Import Data")');
        $examplesSheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $examplesSheet->mergeCells('A1:H1');

        $row = 3;

        // ---------- SCENARIO 1 ----------
        $applySectionTitle($examplesSheet, "A{$row}", 'SCENARIO 1: Simple Item (No Variants)', 'H', 'E2EFDA');
        $row++;

        $examplesSheet->setCellValue("A{$row}", 'Use this for items sold at a single price (no size/color options).');
        $examplesSheet->mergeCells("A{$row}:H{$row}");
        $row += 2;

        $headers1 = ['Item Name', 'Category', 'Selling Price', 'Cost Price', 'SKU', 'Barcode', 'Outlets', 'Taxes'];
        $examplesSheet->fromArray($headers1, null, "A{$row}");
        $applyTableHeaderStyle($examplesSheet, "A{$row}:H{$row}");
        $row++;

        $data1 = [
            ['Burger', 'Food', 12.50, 6.00, 'FOOD-BUR-001', '9550001112223', 'All Outlets', 'GST|Service Tax'],
            ['Mineral Water (500ml)', 'Beverages', 2.50, 1.00, 'BEV-WAT-500', '09550003334445', 'Main Outlet|Branch 1', 'GST'],
            ['Chocolate Bar', 'Retail', 3.90, 2.10, 'RTL-CHO-001', '9550005556667', 'Branch 1|Branch 2', 'GST'],
        ];
        $examplesSheet->fromArray($data1, null, "A{$row}");
        $applyTableBodyStyle($examplesSheet, "A{$row}:H".($row + count($data1) - 1));
        $row += count($data1) + 2;

        // ---------- SCENARIO 2 ----------
        $applySectionTitle($examplesSheet, "A{$row}", 'SCENARIO 2: Item with Variants (Size/Color)', 'H', 'FFF2CC');
        $row++;

        $examplesSheet->setCellValue("A{$row}", 'Pattern: optionally add a parent row (Selling Price empty), then one row per variant (Variant Name/Price/Cost filled). Repeat the Item Name on every row.');
        $examplesSheet->mergeCells("A{$row}:H{$row}");
        $row += 2;

        $headers2 = ['Item Name', 'Category', 'Selling Price', 'Variant Name', 'Variant Price', 'Variant Cost', 'Variant SKU', 'Outlets'];
        $examplesSheet->fromArray($headers2, null, "A{$row}");
        $applyTableHeaderStyle($examplesSheet, "A{$row}:H{$row}");
        $row++;

        $data2 = [
            ['Coffee', 'Beverages', '', '', '', '', '', 'All Outlets'],
            ['Coffee', 'Beverages', '', 'Small', 3.00, 1.20, 'BEV-COF-S', 'All Outlets'],
            ['Coffee', 'Beverages', '', 'Medium', 4.00, 1.50, 'BEV-COF-M', 'All Outlets'],
            ['Coffee', 'Beverages', '', 'Large', 5.00, 2.00, 'BEV-COF-L', 'All Outlets'],

            ['T-Shirt', 'Apparel', '', '', '', '', '', 'Main Outlet|Branch 2'],
            ['T-Shirt', 'Apparel', '', 'Red - S', 25.00, 12.00, 'APP-TSH-RS', 'Main Outlet|Branch 2'],
            ['T-Shirt', 'Apparel', '', 'Red - M', 25.00, 12.00, 'APP-TSH-RM', 'Main Outlet|Branch 2'],
            ['T-Shirt', 'Apparel', '', 'Blue - S', 25.00, 12.00, 'APP-TSH-BS', 'Main Outlet|Branch 2'],
        ];
        $examplesSheet->fromArray($data2, null, "A{$row}");
        $applyTableBodyStyle($examplesSheet, "A{$row}:H".($row + count($data2) - 1));
        $row += count($data2) + 2;

        // ---------- SCENARIO 3 ----------
        $applySectionTitle($examplesSheet, "A{$row}", 'SCENARIO 3: Item with Modifiers', 'H', 'D9E1F2');
        $row++;

        $examplesSheet->setCellValue("A{$row}", 'Modifiers MUST exist in the system before import. Separate groups with | (pipe).');
        $examplesSheet->mergeCells("A{$row}:H{$row}");
        $row += 2;

        $headers3 = ['Item Name', 'Selling Price', 'Modifiers', 'Required Modifier Num', 'Category', 'Taxes', 'Outlets', 'Description'];
        $examplesSheet->fromArray($headers3, null, "A{$row}");
        $applyTableHeaderStyle($examplesSheet, "A{$row}:H{$row}");
        $row++;

        $data3 = [
            ['Pizza', 20.00, 'Size|Toppings|Cheese', 1, 'Food', 'GST|Service Tax', 'All Outlets', 'Customer selects at least 1 modifier group'],
            ['Burger Combo', 18.00, 'Side Choice|Drink Choice', 2, 'Food', 'GST|Service Tax', 'Main Outlet', 'Customer must pick BOTH a side and a drink'],
            ['Iced Tea', 6.00, 'Sugar Level|Ice Level', 2, 'Beverages', 'GST', 'All Outlets', 'Require sugar + ice selection'],
        ];
        $examplesSheet->fromArray($data3, null, "A{$row}");
        $applyTableBodyStyle($examplesSheet, "A{$row}:H".($row + count($data3) - 1));
        $row += count($data3) + 2;

        // ---------- SCENARIO 4 ----------
        $applySectionTitle($examplesSheet, "A{$row}", 'SCENARIO 4: Item Sold by Weight', 'H', 'FCE4D6');
        $row++;

        $examplesSheet->setCellValue("A{$row}", 'Set Sold By = 2. Typically set Enable Inventory = 1 for better tracking/audit.');
        $examplesSheet->mergeCells("A{$row}:H{$row}");
        $row += 2;

        $headers4 = ['Item Name', 'Selling Price', 'Sold By', 'Enable Inventory', 'Cost Price', 'Category', 'SKU', 'Outlets'];
        $examplesSheet->fromArray($headers4, null, "A{$row}");
        $applyTableHeaderStyle($examplesSheet, "A{$row}:H{$row}");
        $row++;

        $data4 = [
            ['Rice (Per Kg)', 6.00, 2, 1, 4.50, 'Groceries', 'GRC-RICE-KG', 'All Outlets'],
            ['Chicken Breast (Per Kg)', 15.90, 2, 1, 12.00, 'Fresh', 'FRS-CHK-KG', 'Main Outlet|Branch 1'],
            ['Grapes (Per Kg)', 19.50, 2, 1, 14.00, 'Fresh', 'FRS-GRP-KG', 'Branch 2'],
        ];
        $examplesSheet->fromArray($data4, null, "A{$row}");
        $applyTableBodyStyle($examplesSheet, "A{$row}:H".($row + count($data4) - 1));
        $row += count($data4) + 1;

        $examplesSheet->freezePane('A3');
        $autoSizeCols($examplesSheet, 'A', 'H');

        // ============================================================
        // SHEET 3: Import Data (Canonical Import Format)
        // ============================================================
        $dataSheet = $spreadsheet->createSheet();
        $dataSheet->setTitle('Import Data');

        // Tracking Enabled removed. Total columns = 18 (A-R).
        $headers = [
            'Item Name',              // A
            'Category',               // B
            'Barcode',                // C (TEXT)
            'SKU',                    // D (TEXT)
            'Selling Price',          // E (0.00)
            'Cost Price',             // F (0.00)
            'Sold By',                // G (0)
            'Description',            // H
            'Variant Name',           // I
            'Variant Price',          // J (0.00)
            'Variant Cost',           // K (0.00)
            'Variant SKU',            // L (TEXT)
            'Variant Barcode',        // M (TEXT)
            'Outlets',                // N
            'Taxes',                  // O
            'Modifiers',              // P
            'Required Modifier Num',  // Q (0)
            'Enable Inventory',       // R (0)
        ];

        $col = 'A';
        foreach ($headers as $header) {
            $dataSheet->setCellValue("{$col}1", $header);
            $dataSheet->getStyle("{$col}1")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $dataSheet->getStyle("{$col}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('4472C4');
            $dataSheet->getStyle("{$col}1")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $col++;
        }

        // Pre-format columns
        $dataSheet->getStyle('C:C')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT); // Barcode
        $dataSheet->getStyle('D:D')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT); // SKU
        $dataSheet->getStyle('L:L')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT); // Variant SKU
        $dataSheet->getStyle('M:M')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT); // Variant Barcode

        $dataSheet->getStyle('E:E')->getNumberFormat()->setFormatCode('0.00'); // Selling Price
        $dataSheet->getStyle('F:F')->getNumberFormat()->setFormatCode('0.00'); // Cost Price
        $dataSheet->getStyle('J:J')->getNumberFormat()->setFormatCode('0.00'); // Variant Price
        $dataSheet->getStyle('K:K')->getNumberFormat()->setFormatCode('0.00'); // Variant Cost

        $dataSheet->getStyle('G:G')->getNumberFormat()->setFormatCode('0'); // Sold By
        $dataSheet->getStyle('Q:Q')->getNumberFormat()->setFormatCode('0'); // Required Modifier Num
        $dataSheet->getStyle('R:R')->getNumberFormat()->setFormatCode('0'); // Enable Inventory

        $sampleRows = [

            ['Burger', 'Food', '9550001112223', 'FOOD-BUR-001', 12.50, 6.00, 1, 'Classic beef burger', '', '', '', '', '', 'All Outlets', 'Service Charge (6%)', '', '', ''],
            ['Mineral Water (500ml)', 'Beverages', '09550003334445', 'BEV-WAT-500', 2.50, 1.00, 1, 'Chilled bottled water', '', '', '', '', '', 'Cafe Mahiranss | Dean Restaurant', 'Service Charge (6%)', '', '', 1],

            ['Coffee', 'Beverages', '', 'BEV-COF', '', '', 1, 'Brewed coffee with size options', '', '', '', '', '', 'All Outlets', 'Service Charge (6%) | Sale Tax', '', '', ''],
            ['Coffee', 'Beverages', '', 'BEV-COF', '', '', 1, '', 'Small', 3.00, 1.20, 'BEV-COF-S', '500456', 'All Outlets', 'Service Charge (6%)', '', '', ''],
            ['Coffee', 'Beverages', '', 'BEV-COF', '', '', 1, '', 'Medium', 4.00, 1.50, 'BEV-COF-M', '500457', 'All Outlets', '', '', '', ''],
            ['Coffee', 'Beverages', '', 'BEV-COF', '', '', 1, '', 'Large', 5.00, 2.00, 'BEV-COF-L', '500458', 'All Outlets', '', '', '', ''],

            ['Pizza', 'Food', '', 'FOOD-PIZ-001', 20.00, 10.00, 1, 'Pizza with modifier groups', '', '', '', '', '', 'All Outlets', '', 'Sauce | Modifier', 1, ''],
            ['Burger Combo', 'Food', '', 'FOOD-COMBO-001', 18.00, 9.00, 1, 'Combo requires side + drink', '', '', '', '', '', 'Cafe Mahiranss | Dean Restaurant', '', 'Modifier', 1, ''],

            ['Rice (Per Kg)', 'Groceries', '', 'GRC-RICE-KG', 6.00, 4.50, 2, 'Sold by weight', '', '', '', '', '', 'All Outlets', '', '', '', 1],
            ['Chicken Breast (Per Kg)', 'Fresh', '', 'FRS-CHK-KG', 15.90, 12.00, 2, 'Sold by weight', '', '', '', '', '', 'Cafe Mahiranss | Dean Restaurant', 'Sale Tax', '', '', 1],
        ];

        $dataSheet->fromArray($sampleRows, null, 'A2');

        $startRow = 2;
        $endRow = 1 + count($sampleRows);

        for ($r = $startRow; $r <= $endRow; $r++) {
            foreach (['C', 'D', 'L', 'M'] as $c) {
                $val = $dataSheet->getCell($c.$r)->getValue();
                if ($val !== null && $val !== '') {
                    $dataSheet->setCellValueExplicit($c.$r, (string) $val, DataType::TYPE_STRING);
                }
            }
        }

        // Wrap text only (no border outlines)
        $dim = $dataSheet->calculateWorksheetDimension();
        $dataSheet->getStyle($dim)->getAlignment()->setWrapText(true);
        $dataSheet->getStyle($dim)->getAlignment()->setVertical(Alignment::VERTICAL_TOP);

        // Keep freeze pane + filter (comment out AutoFilter if you don't want dropdown arrows)
        $dataSheet->freezePane('A2');
        $dataSheet->setAutoFilter($dim);

        // Auto-fit columns ("auto flex")
        $autoSizeCols($dataSheet, 'A', 'R');

        // ============================================================
        // Save (safe: auto rename if locked)
        // ============================================================
        $spreadsheet->setActiveSheetIndex(0);

        $dir = public_path('templates');
        if (! file_exists($dir)) {
            mkdir($dir, 0755, true);
        }

        $base = $dir.DIRECTORY_SEPARATOR.'items_import_template.xlsx';
        $target = $base;

        if (file_exists($target)) {
            $fp = @fopen($target, 'r+');
            if ($fp === false) {
                $target = $dir.DIRECTORY_SEPARATOR.'items_import_template_'.date('Ymd_His').'.xlsx';
            } else {
                fclose($fp);
            }
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($target);

        // The importer reads CSV, so ship the Import Data sheet as a ready-to-fill CSV too.
        $csvTarget = $dir.DIRECTORY_SEPARATOR.'items_import_template.csv';
        $spreadsheet->setActiveSheetIndexByName('Import Data');
        $csvWriter = new Csv($spreadsheet);
        $csvWriter->setSheetIndex($spreadsheet->getActiveSheetIndex());
        $csvWriter->setUseBOM(true);
        $csvWriter->save($csvTarget);

        $this->info('✅ Template generated: '.$target);
        $this->info('✅ CSV template generated: '.$csvTarget);
        $this->info('Sheets: Instructions, Examples, Import Data');
        $this->info('Run: php artisan generate:import-template');

        return 0;
    }
}
