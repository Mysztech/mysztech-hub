<?php

namespace App\Console\Commands;

use App\Models\PusherTriggerLog;
use Illuminate\Console\Command;

class PrunePusherTriggerLogs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pusher-trigger-logs:prune
                            {--days=2 : Number of days to retain pusher trigger logs}
                            {--dry-run : Show how many records would be deleted without actually deleting}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Prune pusher trigger logs older than the specified retention period (default: 2 days)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $days = (int) $this->option('days');
        $dryRun = $this->option('dry-run');

        $query = PusherTriggerLog::where('created_at', '<', now()->subDays($days));

        $count = $query->count();

        if ($count === 0) {
            $this->info("No pusher trigger logs found older than {$days} day(s).");

            return self::SUCCESS;
        }

        if ($dryRun) {
            $this->info("Dry run: Would delete {$count} pusher trigger log(s) older than {$days} day(s).");

            $breakdown = PusherTriggerLog::where('created_at', '<', now()->subDays($days))
                ->selectRaw('category, COUNT(*) as count')
                ->groupBy('category')
                ->get();

            if ($breakdown->isNotEmpty()) {
                $this->table(
                    ['Category', 'Records to Delete'],
                    $breakdown->map(fn ($row) => [$row->category, $row->count])->toArray()
                );
            }

            return self::SUCCESS;
        }

        $deleted = $query->delete();

        $this->info("Successfully deleted {$deleted} pusher trigger log(s) older than {$days} day(s).");

        return self::SUCCESS;
    }
}
