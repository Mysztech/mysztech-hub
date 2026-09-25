<?php

namespace App\Filament\Customer\Resources\Items\Pages;

use App\Filament\Customer\Resources\ImportResource;
use App\Filament\Customer\Resources\Items\ItemResource;
use App\Filament\Imports\ItemImporter;
use App\Models\Item;
use Filament\Actions;
use Filament\Actions\Action;
use Filament\Actions\ImportAction;
use Filament\Actions\Imports\Models\Import;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class ListItems extends ListRecords
{
    protected static string $resource = ItemResource::class;

    protected function getHeaderActions(): array
    {
        $hasActiveImport = $this->hasActiveImport();

        return [
            Action::make('viewActiveImports')
                ->label('View Active Imports')
                ->icon('heroicon-o-clock')
                ->color('warning')
                ->badge()
                ->badgeColor('warning')
                ->url(ImportResource::getUrl('index'))
                ->visible($hasActiveImport),

            ImportAction::make()
                ->importer(ItemImporter::class)
                ->label('Import Items')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->outlined()
                ->modalHeading('Import Items')
                ->modalDescription(new HtmlString('
                    <p>Upload a <strong>.csv</strong> file (Excel files are not accepted) with one row per item, or one row per variant (repeat the Item Name on every variant row).</p>
                    <p style="margin-top: 8px;">Template to fill in and upload:
                        <a href="/templates/items_import_template.csv" download style="color: #3b82f6; font-weight: 500;">items_import_template.csv</a>
                    </p>
                    <p style="margin-top: 8px;">Guide with column descriptions and examples (read-only, cannot be uploaded):
                        <a href="/templates/items_import_template.xlsx" download="items_import_guide.xlsx" style="color: #3b82f6; font-weight: 500;">items_import_guide.xlsx</a>
                    </p>
                    <p style="margin-top: 8px;">To change items you already have, open <strong>Reports</strong> &rarr; <strong>Create New Report</strong> &rarr; <strong>Items export</strong>, edit that file and upload it here with "Update existing items" ticked.</p>
                    <p style="margin-top: 8px; color: #9ca3af; font-size: 13px;">Working in Excel? Use File &rarr; Save As &rarr; CSV UTF-8 before uploading.</p>
                    <p style="margin-top: 8px; color: #9ca3af; font-size: 13px;">Tick "Update existing items" to update items that already exist; otherwise their rows are rejected. Rows that cannot be imported are listed, with the reason, under Import History.</p>
                    <p style="margin-top: 8px; color: #b45309; font-size: 13px;">Note: imported items do not sync to POS devices in real time. After importing, tap "Sync" on each POS device to pull the changes.</p>
                '))
                ->modalSubmitActionLabel('Import')
                ->successNotificationTitle('Import Started')
                ->failureNotificationTitle('Import Failed')
                ->successRedirectUrl(fn (): ?string => $this->latestImportUrl())
                ->visible(fn (): bool => (bool) Auth::user()?->can('create', Item::class))
                ->disabled($hasActiveImport)
                ->tooltip($hasActiveImport ? 'An import is already running. Please wait until it finishes.' : null)
                ->maxRows(10000)
                ->chunkSize(100),

            Actions\CreateAction::make()->icon('heroicon-o-plus'),
        ];
    }

    /**
     * Where to send the user once an import has started: the page that follows its progress.
     * Starting is blocked while one is active, so the user's latest import is the one just created.
     */
    protected function latestImportUrl(): ?string
    {
        $importId = Import::query()
            ->where('importer', ItemImporter::class)
            ->where('user_id', Auth::id())
            ->latest('id')
            ->value('id');

        return $importId ? ImportResource::getUrl('view', ['record' => $importId]) : null;
    }

    /**
     * Imports are only compared per user, matching who can see them in Import History.
     */
    protected function hasActiveImport(): bool
    {
        return Import::query()
            ->where('importer', ItemImporter::class)
            ->where('user_id', Auth::id())
            ->whereIn('processing_status', ['pending', 'processing'])
            ->exists();
    }
}
