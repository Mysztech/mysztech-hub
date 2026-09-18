<?php

namespace App\Filament\Customer\Resources\Items\Pages;

use App\Filament\Customer\Resources\Items\ItemResource;
use App\Filament\Imports\ItemImporter;
use Filament\Actions;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Text;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ListItems extends ListRecords
{
    protected static string $resource = ItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('import')
                ->label('Import Items')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->outlined()
                ->modalHeading('Import Items')
                ->schema([
                    Text::make(new HtmlString('
                        <div style="margin-bottom: 16px;">
                            <a href="/templates/items_import_template.xlsx" 
                               download 
                               style="display: inline-flex; align-items: center; gap: 8px; color: #3b82f6; text-decoration: none; font-weight: 500;">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 20px; height: 20px;">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                </svg>
                                Download Import Template
                            </a>
                        </div>
                        <p style="color: #9ca3af; font-size: 13px;">Upload an Excel file (.xlsx) with items to import.</p>
                        <p style="color: #b45309; font-size: 13px; margin-top: 8px;">Note: imported items do not sync to POS devices in real time. After importing, tap "Sync" on each POS device to pull the changes.</p>
                    ')),
                    FileUpload::make('file')
                        ->label('')
                        ->disk('public')
                        ->directory('imports')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                        ])
                        ->maxSize(10240)
                        ->required(),
                ])
                ->action(function (array $data) {
                    $this->processImport($data['file']);
                }),
            Actions\CreateAction::make()->icon('heroicon-o-plus'),
        ];
    }

    protected function processImport(string $filePath): void
    {
        $fullPath = Storage::disk('public')->path($filePath);
        $fileName = basename($filePath);

        try {
            // Read Excel file
            $spreadsheet = IOFactory::load($fullPath);

            // Find the Import Data sheet
            $sheetNames = $spreadsheet->getSheetNames();
            $importSheetIndex = array_search('Import Data', $sheetNames);

            if ($importSheetIndex !== false) {
                $worksheet = $spreadsheet->getSheet($importSheetIndex);
            } else {
                $worksheet = $spreadsheet->getActiveSheet();
            }

            $rows = $worksheet->toArray();

            if (count($rows) < 2) {
                Notification::make()
                    ->title('Import Failed')
                    ->body('No data found in the Excel file.')
                    ->danger()
                    ->send();

                return;
            }

            // Define expected headers in order
            $expectedHeaders = [
                'item_name', 'category', 'barcode', 'sku', 'selling_price', 'cost_price',
                'sold_by', 'description', 'variant_name', 'variant_price', 'variant_cost',
                'variant_sku', 'variant_barcode', 'outlets', 'taxes', 'modifiers', 'required_modifier_num',
                'enable_inventory',
            ];

            // Check if first row looks like headers
            $firstRowLower = array_map(fn ($h) => strtolower(trim($h ?? '')), $rows[0]);
            $isHeaderRow = in_array('item name', $firstRowLower) || in_array('item_name', $firstRowLower);

            if ($isHeaderRow) {
                $headers = array_map(fn ($h) => strtolower(str_replace(' ', '_', trim($h ?? ''))), $rows[0]);
                $dataRows = array_slice($rows, 1);
            } else {
                $headers = $expectedHeaders;
                $dataRows = $rows;
            }

            // Filter empty rows
            $dataRows = array_filter($dataRows, function ($row) {
                return ! empty(array_filter($row, fn ($cell) => trim($cell ?? '') !== ''));
            });

            if (empty($dataRows)) {
                Notification::make()
                    ->title('Import Failed')
                    ->body('No data rows found.')
                    ->danger()
                    ->send();

                return;
            }

            // Map rows to associative arrays
            $mappedRows = [];
            foreach ($dataRows as $sourceRowIndex => $row) {
                $mapped = [];
                foreach ($headers as $i => $header) {
                    if (! empty($header)) {
                        $mapped[$header] = $row[$i] ?? '';
                    }
                }
                $mapped['_row_number'] = $isHeaderRow ? $sourceRowIndex + 2 : $sourceRowIndex + 1;
                $mappedRows[] = $mapped;
            }

            // Process with ItemImporter
            $importer = new ItemImporter;
            $result = $importer->import($mappedRows, $fileName, $filePath);

            // Get current user for database notification
            $user = Auth::user();

            // Build summary stats
            $createdCount = $result['created_count'] ?? 0;
            $updatedCount = $result['updated_count'] ?? 0;
            $ignoredCount = $result['ignored_count'] ?? 0;
            $errorCount = $result['error_count'] ?? 0;

            // Show notification with results
            if ($errorCount === 0 && $ignoredCount === 0) {
                // All success (created or updated)
                $body = "Import Summary:\n";
                if ($createdCount > 0) {
                    $body .= "- Created: {$createdCount} items\n";
                }
                if ($updatedCount > 0) {
                    $body .= "- Updated: {$updatedCount} items\n";
                }
                $body .= "\nImported items are not pushed to POS devices in real time — tap \"Sync\" on each device to pull them.";

                Notification::make()
                    ->title('Import Completed')
                    ->body($body)
                    ->success()
                    ->sendToDatabase($user)
                    ->send();
            } elseif ($errorCount === 0) {
                // Some ignored (no changes)
                $body = "Import Summary:\n";
                if ($createdCount > 0) {
                    $body .= "- Created: {$createdCount} items\n";
                }
                if ($updatedCount > 0) {
                    $body .= "- Updated: {$updatedCount} items\n";
                }
                if ($ignoredCount > 0) {
                    $body .= "- Unchanged: {$ignoredCount} items (skipped)\n";
                }
                $body .= "\nImported items are not pushed to POS devices in real time — tap \"Sync\" on each device to pull them.";

                Notification::make()
                    ->title('Import Completed')
                    ->body($body)
                    ->success()
                    ->sendToDatabase($user)
                    ->send();
            } elseif (($result['completed_count'] ?? 0) > 0) {
                // Partial success - some items imported, some failed
                $body = "Import Summary:\n";
                if ($createdCount > 0) {
                    $body .= "- Created: {$createdCount} items\n";
                }
                if ($updatedCount > 0) {
                    $body .= "- Updated: {$updatedCount} items\n";
                }
                if ($ignoredCount > 0) {
                    $body .= "- Unchanged: {$ignoredCount} items\n";
                }
                if ($errorCount > 0) {
                    $body .= "- Failed: {$errorCount} items\n";
                }
                $body .= "\nImported items are not pushed to POS devices in real time — tap \"Sync\" on each device to pull them.";
                $body .= "\nView Import History for error details.";

                Notification::make()
                    ->title('Partial Import')
                    ->body($body)
                    ->warning()
                    ->persistent()
                    ->sendToDatabase($user)
                    ->send();
            } else {
                // All items failed
                $errorSummary = $this->formatErrorSummary($result['errors']);

                Notification::make()
                    ->title('Import Failed')
                    ->body("Failed to import {$errorCount} items.\n\n{$errorSummary}")
                    ->danger()
                    ->persistent()
                    ->sendToDatabase($user)
                    ->send();
            }

            // Delete the uploaded file after processing to save storage
            Storage::disk('public')->delete($filePath);

        } catch (\Exception $e) {
            // Delete the file even if import fails
            Storage::disk('public')->delete($filePath);

            Notification::make()
                ->title('Import Error')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * Format error summary for notification
     */
    protected function formatErrorSummary(array $errors): string
    {
        $lines = [];
        foreach (array_slice($errors, 0, 5) as $error) {
            $lines[] = "Row {$error['row']}: {$error['error']}";
        }

        if (count($errors) > 5) {
            $lines[] = '... and '.(count($errors) - 5).' more errors';
            $lines[] = 'View Import History for full details.';
        }

        return implode("\n", $lines);
    }

    /**
     * Count warnings (non-fatal) from errors array
     */
    protected function countWarnings(array $errors): int
    {
        return count(array_filter($errors, function ($error) {
            return str_contains($error['error'] ?? '', 'WARNING') ||
                   ($error['data']['warning'] ?? false);
        }));
    }
}
