<?php

namespace App\Console\Commands;

use App\Models\ItemRepresentation;
use App\Models\ReceiptSetting;
use App\Models\Slideshow;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanupMissingFiles extends Command
{
    protected $signature = 'files:cleanup-missing {--dry-run : Run without making changes} {--debug : Show detailed output}';

    protected $description = 'Remove database records for files that do not exist on disk';

    protected $stats = [
        'item_representations' => ['removed' => 0, 'kept' => 0],
        'receipt_settings' => ['removed' => 0, 'kept' => 0],
        'slideshows' => ['removed' => 0, 'kept' => 0],
    ];

    public function handle()
    {
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->warn('Running in DRY-RUN mode - no records will be deleted');
        }

        $this->info('Starting cleanup of missing files...');
        $this->newLine();

        $this->cleanupItemRepresentations($dryRun);
        $this->cleanupReceiptSettings($dryRun);
        $this->cleanupSlideshows($dryRun);

        $this->newLine();
        $this->displaySummary();

        return Command::SUCCESS;
    }

    protected function cleanupItemRepresentations($dryRun)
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
                $this->stats['item_representations']['kept']++;
                continue;
            }

            $companyId = $itemRep->item?->outlets?->first()?->company_id;
            $fileName = $itemRep->image_path;
            
            if (str_contains($fileName, '/')) {
                $this->stats['item_representations']['kept']++;
                continue;
            }
            
            $oldPath = 'images/item_representation/' . $fileName;
            $fileExists = Storage::disk('item')->exists($oldPath);

            if (!$companyId) {
                if ($this->option('debug')) {
                    $this->newLine();
                    $this->warn("  No company_id: {$fileName}");
                }
                if (!$dryRun) {
                    $itemRep->update(['image_path' => null]);
                }
                $this->stats['item_representations']['removed']++;
            } elseif (!$fileExists) {
                if ($this->option('debug')) {
                    $this->newLine();
                    $this->warn("  File missing: {$fileName}");
                }
                if (!$dryRun) {
                    $itemRep->update(['image_path' => null]);
                }
                $this->stats['item_representations']['removed']++;
            } else {
                if ($this->option('debug')) {
                    $this->newLine();
                    $this->info("  Keeping: {$fileName}");
                }
                $this->stats['item_representations']['kept']++;
            }
        }

        $progressBar->finish();
        $this->newLine();
    }

    protected function cleanupReceiptSettings($dryRun)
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
            $hasEmailedLogo = (bool) $receiptSetting->emailed_logo;
            $hasPrintedLogo = (bool) $receiptSetting->printed_logo;
            $updated = false;

            if ($receiptSetting->emailed_logo) {
                $fileName = $receiptSetting->emailed_logo;
                
                if (!str_contains($fileName, '/')) {
                    $oldPath = 'images/receipt/' . $fileName;

                    if (!$companyId || !Storage::disk('receipt')->exists($oldPath)) {
                        if (!$dryRun) {
                            $receiptSetting->emailed_logo = null;
                        }
                        $updated = true;
                    }
                }
            }

            if ($receiptSetting->printed_logo) {
                $fileName = $receiptSetting->printed_logo;
                
                if (!str_contains($fileName, '/')) {
                    $oldPath = 'images/receipt/' . $fileName;

                    if (!$companyId || !Storage::disk('receipt')->exists($oldPath)) {
                        if (!$dryRun) {
                            $receiptSetting->printed_logo = null;
                        }
                        $updated = true;
                    }
                }
            }

            if ($updated) {
                if (!$dryRun) {
                    $receiptSetting->save();
                }
                $this->stats['receipt_settings']['removed']++;
            } else {
                $this->stats['receipt_settings']['kept']++;
            }
        }

        $progressBar->finish();
        $this->newLine();
    }

    protected function cleanupSlideshows($dryRun)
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
            $updated = false;

            if ($slideshow->images && is_array($slideshow->images)) {
                $validImages = [];
                foreach ($slideshow->images as $fileName) {
                    if (str_contains($fileName, '/')) {
                        $validImages[] = $fileName;
                        continue;
                    }
                    
                    $oldPath = 'images/slideshow/' . $fileName;

                    if ($companyId && Storage::disk('slideshow')->exists($oldPath)) {
                        $validImages[] = $fileName;
                    } else {
                        $updated = true;
                    }
                }

                if (!$dryRun && $updated) {
                    $slideshow->images = $validImages;
                }
            }

            if ($slideshow->qr_payment_path) {
                $fileName = $slideshow->qr_payment_path;
                
                if (!str_contains($fileName, '/')) {
                    $oldPath = 'images/slideshow/' . $fileName;

                    if (!$companyId || !Storage::disk('slideshow')->exists($oldPath)) {
                        if (!$dryRun) {
                            $slideshow->qr_payment_path = null;
                        }
                        $updated = true;
                    }
                }
            }

            if ($updated) {
                if (!$dryRun) {
                    $slideshow->save();
                }
                $this->stats['slideshows']['removed']++;
            } else {
                $this->stats['slideshows']['kept']++;
            }
        }

        $progressBar->finish();
        $this->newLine();
    }

    protected function displaySummary()
    {
        $this->info('=== Summary ===');
        $this->newLine();

        $this->table(
            ['Type', 'Removed', 'Kept'],
            [
                [
                    'Item Representations',
                    $this->stats['item_representations']['removed'],
                    $this->stats['item_representations']['kept']
                ],
                [
                    'Receipt Settings',
                    $this->stats['receipt_settings']['removed'],
                    $this->stats['receipt_settings']['kept']
                ],
                [
                    'Slideshows',
                    $this->stats['slideshows']['removed'],
                    $this->stats['slideshows']['kept']
                ],
            ]
        );

        $totalRemoved = array_sum(array_column($this->stats, 'removed'));

        $this->newLine();
        if ($totalRemoved > 0) {
            $this->info("Successfully cleaned up {$totalRemoved} records");
        } else {
            $this->info("No records needed cleanup");
        }
    }
}
