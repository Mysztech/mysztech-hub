<?php

namespace App\Console\Commands;

use App\Console\Concerns\ScopesToCompany;
use App\Models\PrintReceiptCache;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Spatie\DeletedModels\Models\DeletedModel;

class PurgeTombstonedPrintReceiptCache extends Command
{
    use ScopesToCompany;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'print-receipt-cache:purge-tombstoned
                            {--dry-run : Show how many records would be deleted without actually deleting}
                            {--company= : Limit to a single company ID}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete print receipt cache rows that still exist although deleted_models already has a tombstone for them (no new tombstone is written)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        $tombstoned = DeletedModel::query()
            ->where('model', (new PrintReceiptCache)->getMorphClass())
            ->select('key');

        $query = PrintReceiptCache::query()
            ->withoutGlobalScopes()
            ->whereIn('id', $tombstoned);

        $this->limitToOutlets($query, $this->companyOutletIds());

        $count = $query->count();

        if ($count === 0) {
            $this->info('No print receipt cache records found that are still present after being deleted.');

            return self::SUCCESS;
        }

        if ($dryRun) {
            $this->info("Dry run: Would delete {$count} print receipt cache record(s) that already have a tombstone.");

            return self::SUCCESS;
        }

        $deleted = 0;

        $query->chunkById(200, function (Collection $rows) use (&$deleted): void {
            $ids = $rows->modelKeys();

            // The tombstone already exists, so the rows are removed without
            // writing another one (a second insert would violate the unique
            // (model, key) index). Touching the existing tombstone lets devices
            // that synced past the original delete pull the deletion again.
            DeletedModel::query()
                ->where('model', (new PrintReceiptCache)->getMorphClass())
                ->whereIn('key', $ids)
                ->update(['updated_at' => now()]);

            foreach ($rows as $row) {
                $row->deleteWithoutKeeping();
                $deleted++;
            }
        });

        $this->info("Successfully deleted {$deleted} print receipt cache record(s) that already had a tombstone.");

        return self::SUCCESS;
    }
}
