<?php

namespace App\Console\Commands;

use App\Models\PendingChangeTrace;
use Illuminate\Console\Command;

class PrunePendingChangeTraces extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pending-change-traces:prune
                            {--days= : Number of days to retain traces (default: data-sync.change_trace.retention_days)}
                            {--dry-run : Show how many records would be deleted without actually deleting}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Prune pending change traces older than the retention period';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?? config('data-sync.change_trace.retention_days', 14));

        $query = PendingChangeTrace::query()->where('created_at', '<', now()->subDays($days));

        $count = $query->count();

        if ($count === 0) {
            $this->info("No pending change traces found older than {$days} day(s).");

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->info("Dry run: Would delete {$count} pending change trace(s) older than {$days} day(s).");

            return self::SUCCESS;
        }

        $deleted = $query->delete();

        $this->info("Successfully deleted {$deleted} pending change trace(s) older than {$days} day(s).");

        return self::SUCCESS;
    }
}
