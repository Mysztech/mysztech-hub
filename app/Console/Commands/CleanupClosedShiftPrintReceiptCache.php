<?php

namespace App\Console\Commands;

use App\Console\Concerns\ScopesToCompany;
use App\Enums\PrintReceiptCacheStatusEnum;
use App\Models\PrintReceiptCache;
use Illuminate\Console\Command;

class CleanupClosedShiftPrintReceiptCache extends Command
{
    use ScopesToCompany;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'print-receipt-cache:cleanup-closed-shifts
                            {--dry-run : Show how many records would be deleted without actually deleting}
                            {--company= : Limit to a single company ID}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete failed print receipt cache records for shifts that are already closed';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        $query = PrintReceiptCache::query()
            ->whereNotNull('shift_id')
            ->where('status', PrintReceiptCacheStatusEnum::Failed()->value)
            ->whereHas('shift', function ($shiftQuery) {
                $shiftQuery->whereNotNull('closed_at');
            });

        $this->limitToOutlets($query, $this->companyOutletIds());

        $count = $query->count();

        if ($count === 0) {
            $this->info('No failed print receipt cache records found for closed shifts.');

            return self::SUCCESS;
        }

        if ($dryRun) {
            $this->info("Dry run: Would delete {$count} failed print receipt cache record(s) for closed shifts.");

            return self::SUCCESS;
        }

        $deleted = $query->delete();

        $this->info("Successfully deleted {$deleted} failed print receipt cache record(s) for closed shifts.");

        return self::SUCCESS;
    }
}
