<?php

namespace App\Console\Commands;

use App\Models\Page;
use Illuminate\Console\Command;

class AssignPageSortOrder extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'page:assign-sort-order {--dry-run : Preview changes without saving}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Assign sort order to existing pages based on updated_at timestamp';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->info('Running in dry-run mode. No changes will be saved.');
        }

        $this->info('Starting to assign sort order to pages...');

        // Get all pages grouped by outlet_id
        $pages = Page::orderBy('outlet_id')->orderBy('updated_at', 'asc')->get();

        if ($pages->isEmpty()) {
            $this->warn('No pages found in the database.');

            return 0;
        }

        $this->info("Found {$pages->count()} pages to process.");

        $bar = $this->output->createProgressBar($pages->count());
        $bar->start();

        $changes = [];

        // Group pages by outlet_id and assign sort order per outlet
        $pagesByOutlet = $pages->groupBy('outlet_id');

        foreach ($pagesByOutlet as $outletId => $outletPages) {
            $sortOrder = 0;
            foreach ($outletPages as $page) {
                $oldSort = $page->sort;
                $newSort = $sortOrder;

                if ($dryRun) {
                    $changes[] = [
                        'id' => $page->id,
                        'name' => $page->name,
                        'outlet_id' => $outletId,
                        'old_sort' => $oldSort,
                        'new_sort' => $newSort,
                    ];
                } else {
                    $page->sort = $newSort;
                    $page->save();
                }

                $sortOrder++;
                $bar->advance();
            }
        }

        $bar->finish();
        $this->newLine();

        if ($dryRun) {
            $this->info("Dry run completed. The following changes would be made:");
            $this->newLine();

            foreach ($pagesByOutlet as $outletId => $outletPages) {
                $this->line("Outlet ID: {$outletId}");
                $outletChanges = array_filter($changes, fn($c) => $c['outlet_id'] == $outletId);
                foreach ($outletChanges as $change) {
                    $this->line("  - Page #{$change['id']} ({$change['name']}): {$change['old_sort']} → {$change['new_sort']}");
                }
                $this->newLine();
            }

            $this->warn('No changes were saved. Run without --dry-run to apply changes.');
        } else {
            $this->info("Successfully assigned sort order to all pages across {$pagesByOutlet->count()} outlet(s)!");
        }

        return 0;
    }
}
