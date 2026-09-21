<?php

namespace App\Filament\Customer\Resources\Items\Pages;

use App\Enums\ReportTypeEnum;
use App\Filament\Customer\Resources\ImportResource;
use App\Filament\Customer\Resources\Items\ItemResource;
use App\Filament\Customer\Resources\Reports\ReportResource;
use App\Filament\Imports\ItemImporter;
use App\Models\Category;
use App\Models\Item;
use App\Models\Outlet;
use App\Models\Report;
use App\Services\Reports\ItemsExport;
use Filament\Actions;
use Filament\Actions\Action;
use Filament\Actions\ImportAction;
use Filament\Actions\Imports\Models\Import;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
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

            $this->exportAction(),

            Actions\CreateAction::make()->icon('heroicon-o-plus'),
        ];
    }

    /**
     * Generates a CSV in the import template's layout in the background; it is kept under Reports
     * so it can be downloaded again, edited and uploaded through Import Items to update in bulk.
     */
    protected function exportAction(): Action
    {
        return Action::make('exportItems')
            ->label('Export Items')
            ->icon('heroicon-o-arrow-down-tray')
            ->color('gray')
            ->outlined()
            ->modalHeading('Export Items')
            ->modalDescription(new HtmlString('
                <p>Generates a <strong>.csv</strong> file in the same layout as the import template, with one row per item (or one row per variant). It is generated in the background and kept under <strong>Reports</strong>, where you can download it at any time.</p>
                <p style="margin-top: 8px;">To update items in bulk: edit the file, then upload it with <strong>Import Items</strong> and tick "Update existing items".</p>
                <p style="margin-top: 8px; color: #9ca3af; font-size: 13px;">Items are matched by SKU, then barcode, then name, so give an item a SKU or barcode before renaming it in the file. Importing never removes outlets, taxes, modifiers or variants; it only adds or updates them.</p>
            '))
            ->modalSubmitActionLabel('Generate export')
            ->schema([
                Select::make('category_ids')
                    ->label('Categories')
                    ->options(fn (): array => Category::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->native(false)
                    ->placeholder('All categories'),

                Select::make('outlet_ids')
                    ->label('Outlets')
                    ->options(fn (): array => Outlet::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->native(false)
                    ->placeholder('All outlets'),
            ])
            ->visible(fn (): bool => (bool) Auth::user()?->can('create', Item::class))
            ->action(function (array $data, self $livewire): void {
                if (Report::hasActive(Auth::id(), ReportTypeEnum::ItemsExport)) {
                    Notification::make()
                        ->title('An export is already being generated')
                        ->body('Please wait until it finishes, or open Reports to follow it.')
                        ->warning()
                        ->send();

                    return;
                }

                ItemsExport::request(Auth::user(), $data);

                Notification::make()
                    ->title('Export started')
                    ->body('The file will be ready under Reports shortly.')
                    ->success()
                    ->send();

                $livewire->redirect(ReportResource::getUrl('index'));
            });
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
