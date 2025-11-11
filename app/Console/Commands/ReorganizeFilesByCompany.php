<?php

namespace App\Console\Commands;

use App\Models\Item;
use App\Models\ItemRepresentation;
use App\Models\Outlet;
use App\Models\ReceiptSetting;
use App\Models\Slideshow;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class ReorganizeFilesByCompany extends Command
{
    protected $signature = 'files:reorganize-by-company {--dry-run : Run without making changes}';

    protected $description = 'Reorganize files from flat structure to company-based folder structure';

    protected $stats = [
        'item_representations' => ['moved' => 0, 'failed' => 0, 'skipped' => 0],
        'receipt_settings' => ['moved' => 0, 'failed' => 0, 'skipped' => 0],
        'slideshows' => ['moved' => 0, 'failed' => 0, 'skipped' => 0],
    ];

    public function handle()
    {
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->warn('Running in DRY-RUN mode - no files will be moved');
        }

        $this->info('Starting file reorganization...');
        $this->newLine();

        $this->reorganizeItemRepresentations($dryRun);
        $this->reorganizeReceiptSettings($dryRun);
        $this->reorganizeSlideshows($dryRun);

        $this->newLine();
        $this->displaySummary();

        return Command::SUCCESS;
    }

    protected function reorganizeItemRepresentations($dryRun)
    {
        $this->info('Processing Item Representations...');

        $itemRepresentations = ItemRepresentation::whereNotNull('image_path')
            ->with('item.outlets.company')
            ->get();

        $progressBar = $this->output->createProgressBar($itemRepresentations->count());
        $progressBar->start();

        foreach ($itemRepresentations as $itemRep) {
            $progressBar->advance();

            if (!$itemRep->image_path) {
                $this->stats['item_representations']['skipped']++;
                continue;
            }

            $companyId = $itemRep->item?->outlets?->first()?->company_id;

            if (!$companyId) {
                $this->stats['item_representations']['failed']++;
                $this->newLine();
                $this->error("  No company_id found for ItemRepresentation ID: {$itemRep->id}");
                continue;
            }

            $fileName = $itemRep->image_path;
            $oldPath = 'images/item_representation/' . $fileName;
            $newPath = $companyId . '/item-representation/' . $fileName;

            if ($this->moveFile('item', $oldPath, $newPath, $dryRun)) {
                if (!$dryRun) {
                    $itemRep->update(['image_path' => $newPath]);
                }
                $this->stats['item_representations']['moved']++;
            } else {
                $this->stats['item_representations']['failed']++;
            }
        }

        $progressBar->finish();
        $this->newLine();
    }

    protected function reorganizeReceiptSettings($dryRun)
    {
        $this->info('Processing Receipt Settings...');

        $receiptSettings = ReceiptSetting::where(function ($query) {
            $query->whereNotNull('emailed_logo')
                  ->orWhereNotNull('printed_logo');
        })
        ->with('outlet.company')
        ->get();

        $progressBar = $this->output->createProgressBar($receiptSettings->count());
        $progressBar->start();

        foreach ($receiptSettings as $receiptSetting) {
            $progressBar->advance();

            $companyId = $receiptSetting->outlet?->company_id;

            if (!$companyId) {
                $this->stats['receipt_settings']['failed']++;
                $this->newLine();
                $this->error("  No company_id found for ReceiptSetting ID: {$receiptSetting->id}");
                continue;
            }

            $updated = false;

            if ($receiptSetting->emailed_logo) {
                $fileName = $receiptSetting->emailed_logo;
                $oldPath = 'images/receipt/' . $fileName;
                $newPath = $companyId . '/receipt-setting/' . $fileName;

                if ($this->moveFile('receipt', $oldPath, $newPath, $dryRun)) {
                    if (!$dryRun) {
                        $receiptSetting->emailed_logo = $newPath;
                    }
                    $updated = true;
                } else {
                    $this->stats['receipt_settings']['failed']++;
                }
            }

            if ($receiptSetting->printed_logo) {
                $fileName = $receiptSetting->printed_logo;
                $oldPath = 'images/receipt/' . $fileName;
                $newPath = $companyId . '/receipt-setting/' . $fileName;

                if ($this->moveFile('receipt', $oldPath, $newPath, $dryRun)) {
                    if (!$dryRun) {
                        $receiptSetting->printed_logo = $newPath;
                    }
                    $updated = true;
                } else {
                    $this->stats['receipt_settings']['failed']++;
                }
            }

            if ($updated) {
                if (!$dryRun) {
                    $receiptSetting->save();
                }
                $this->stats['receipt_settings']['moved']++;
            } else {
                $this->stats['receipt_settings']['skipped']++;
            }
        }

        $progressBar->finish();
        $this->newLine();
    }

    protected function reorganizeSlideshows($dryRun)
    {
        $this->info('Processing Slideshows...');

        $slideshows = Slideshow::where(function ($query) {
            $query->whereNotNull('images')
                  ->orWhereNotNull('qr_payment_path');
        })
        ->with('outlet.company')
        ->get();

        $progressBar = $this->output->createProgressBar($slideshows->count());
        $progressBar->start();

        foreach ($slideshows as $slideshow) {
            $progressBar->advance();

            $companyId = $slideshow->outlet?->company_id;

            if (!$companyId) {
                $this->stats['slideshows']['failed']++;
                $this->newLine();
                $this->error("  No company_id found for Slideshow ID: {$slideshow->id}");
                continue;
            }

            $updated = false;

            if ($slideshow->images && is_array($slideshow->images)) {
                $newImages = [];
                foreach ($slideshow->images as $fileName) {
                    $oldPath = 'images/slideshow/' . $fileName;
                    $newPath = $companyId . '/slideshow/' . $fileName;

                    if ($this->moveFile('slideshow', $oldPath, $newPath, $dryRun)) {
                        $newImages[] = $newPath;
                        $updated = true;
                    } else {
                        $newImages[] = $fileName;
                        $this->stats['slideshows']['failed']++;
                    }
                }

                if (!$dryRun && $updated) {
                    $slideshow->images = $newImages;
                }
            }

            if ($slideshow->qr_payment_path) {
                $fileName = $slideshow->qr_payment_path;
                $oldPath = 'images/slideshow/' . $fileName;
                $newPath = $companyId . '/slideshow/' . $fileName;

                if ($this->moveFile('slideshow', $oldPath, $newPath, $dryRun)) {
                    if (!$dryRun) {
                        $slideshow->qr_payment_path = $newPath;
                    }
                    $updated = true;
                } else {
                    $this->stats['slideshows']['failed']++;
                }
            }

            if ($updated) {
                if (!$dryRun) {
                    $slideshow->save();
                }
                $this->stats['slideshows']['moved']++;
            } else {
                $this->stats['slideshows']['skipped']++;
            }
        }

        $progressBar->finish();
        $this->newLine();
    }

    protected function moveFile($disk, $oldPath, $newPath, $dryRun)
    {
        $storage = Storage::disk($disk);

        if (!$storage->exists($oldPath)) {
            $this->newLine();
            $this->error("  File not found: {$oldPath} on disk '{$disk}' (root: {$storage->path('')})");
            return false;
        }

        if ($dryRun) {
            return true;
        }

        $newDir = dirname($newPath);
        if (!$storage->exists($newDir)) {
            $storage->makeDirectory($newDir);
        }

        if ($storage->exists($newPath)) {
            return true;
        }

        return $storage->move($oldPath, $newPath);
    }

    protected function displaySummary()
    {
        $this->info('=== Summary ===');
        $this->newLine();

        $this->table(
            ['Type', 'Moved', 'Failed', 'Skipped'],
            [
                [
                    'Item Representations',
                    $this->stats['item_representations']['moved'],
                    $this->stats['item_representations']['failed'],
                    $this->stats['item_representations']['skipped']
                ],
                [
                    'Receipt Settings',
                    $this->stats['receipt_settings']['moved'],
                    $this->stats['receipt_settings']['failed'],
                    $this->stats['receipt_settings']['skipped']
                ],
                [
                    'Slideshows',
                    $this->stats['slideshows']['moved'],
                    $this->stats['slideshows']['failed'],
                    $this->stats['slideshows']['skipped']
                ],
            ]
        );

        $totalMoved = array_sum(array_column($this->stats, 'moved'));
        $totalFailed = array_sum(array_column($this->stats, 'failed'));

        $this->newLine();
        if ($totalFailed > 0) {
            $this->warn("Completed with {$totalFailed} failures");
        } else {
            $this->info("Successfully processed {$totalMoved} files");
        }
    }
}
