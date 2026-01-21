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
    protected $signature = 'page:assign-sort-order';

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

        // Group pages by outlet_id and assign sort order per outlet
        $pagesByOutlet = $pages->groupBy('outlet_id');

        foreach ($pagesByOutlet as $outletId => $outletPages) {
            $sortOrder = 0;
            foreach ($outletPages as $page) {
                $page->sort = $sortOrder;
                $page->save();
                $sortOrder++;
                $bar->advance();
            }
        }

        $bar->finish();
        $this->newLine();
        $this->info("Successfully assigned sort order to all pages across {$pagesByOutlet->count()} outlet(s)!");

        return 0;
    }
}
