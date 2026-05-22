<?php

namespace App\Console\Commands;

use App\Models\DeletedPivot;
use Illuminate\Console\Command;

class PruneDeletedPivots extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'deleted-pivots:prune
                            {--months=1 : Number of months to retain deleted pivot data}
                            {--dry-run : Show how many records would be deleted without actually deleting}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Prune deleted pivot records older than the specified retention period (default: 3 months)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $months = (int) $this->option('months');
        $dryRun = $this->option('dry-run');

        $query = DeletedPivot::where('created_at', '<=', now()->subMonths($months));

        $count = $query->count();

        if ($count === 0) {
            $this->info('No deleted pivot records found older than ' . $months . ' months.');
            return self::SUCCESS;
        }

        if ($dryRun) {
            $this->info("Dry run: Would delete {$count} deleted pivot record(s) older than {$months} month(s).");

            // Show breakdown by pivot table
            $breakdown = DeletedPivot::where('created_at', '<=', now()->subMonths($months))
                ->selectRaw('pivot_table, COUNT(*) as count')
                ->groupBy('pivot_table')
                ->get();

            if ($breakdown->isNotEmpty()) {
                $this->table(
                    ['Pivot Table', 'Records to Delete'],
                    $breakdown->map(fn($row) => [$row->pivot_table, $row->count])->toArray()
                );
            }

            return self::SUCCESS;
        }

        $deleted = $query->delete();

        $this->info("Successfully deleted {$deleted} deleted pivot record(s) older than {$months} month(s).");

        return self::SUCCESS;
    }
}
