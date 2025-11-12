<?php

namespace App\Console\Commands;

use App\Models\ItemRepresentation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanOrphanedItemRepresentations extends Command
{
    protected $signature = 'item-representations:clean-orphaned {--dry-run : Preview deletions without removing records} {--with-files : Also delete associated image files}';

    protected $description = 'Delete ItemRepresentations that are not linked to any item';

    protected $deletedCount = 0;
    protected $filesDeletedCount = 0;
    protected $filesFailedCount = 0;

    public function handle()
    {
        $dryRun = $this->option('dry-run');
        $withFiles = $this->option('with-files');

        if ($dryRun) {
            $this->warn('Running in DRY-RUN mode - no records or files will be deleted');
        }

        $this->info('Finding orphaned ItemRepresentations...');
        $this->newLine();

        $orphaned = ItemRepresentation::whereDoesntHave('item')->get();

        if ($orphaned->isEmpty()) {
            $this->info('No orphaned ItemRepresentations found.');
            return Command::SUCCESS;
        }

        $this->info("Found {$orphaned->count()} orphaned ItemRepresentation(s)");
        $withImagesCount = $orphaned->whereNotNull('image_path')->count();
        $this->info("  - {$withImagesCount} with image files");
        $this->newLine();

        if (!$dryRun && !$this->confirm('Do you want to proceed with deletion?', true)) {
            $this->warn('Operation cancelled.');
            return Command::SUCCESS;
        }

        $this->newLine();
        $progressBar = $this->output->createProgressBar($orphaned->count());
        $progressBar->start();

        foreach ($orphaned as $itemRep) {
            $progressBar->advance();

            if ($withFiles && $itemRep->image_path) {
                $this->deleteImageFile($itemRep->image_path, $dryRun);
            }

            if (!$dryRun) {
                $itemRep->delete();
            }
            $this->deletedCount++;
        }

        $progressBar->finish();
        $this->newLine(2);

        $this->displaySummary($dryRun, $withFiles);

        return Command::SUCCESS;
    }

    protected function deleteImageFile($imagePath, $dryRun)
    {
        $disk = Storage::disk('item');

        if (!$disk->exists($imagePath)) {
            return;
        }

        if ($dryRun) {
            $this->filesDeletedCount++;
            return;
        }

        if ($disk->delete($imagePath)) {
            $this->filesDeletedCount++;
        } else {
            $this->filesFailedCount++;
        }
    }

    protected function displaySummary($dryRun, $withFiles)
    {
        $this->info('=== Summary ===');
        $this->newLine();

        if ($dryRun) {
            $this->line("Would delete {$this->deletedCount} orphaned ItemRepresentation(s)");
            if ($withFiles) {
                $this->line("Would delete {$this->filesDeletedCount} image file(s)");
            }
        } else {
            $this->info("Deleted {$this->deletedCount} orphaned ItemRepresentation(s)");
            if ($withFiles) {
                $this->info("Deleted {$this->filesDeletedCount} image file(s)");
                if ($this->filesFailedCount > 0) {
                    $this->warn("Failed to delete {$this->filesFailedCount} image file(s)");
                }
            }
        }

        $this->newLine();
    }
}
