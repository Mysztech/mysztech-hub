<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FixNullUpdatedAt extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:fix-null-updated-at {--table=* : Specific tables to process} {--dry-run : Run without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix NULL updated_at values by copying from created_at';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info("Scanning database for NULL updated_at values...\n");

        $dryRun = $this->option('dry-run');
        $specificTables = $this->option('table');

        if ($dryRun) {
            $this->warn("DRY RUN MODE - No changes will be made\n");
        }

        $db = DB::connection();

        if (!empty($specificTables)) {
            $tables = $specificTables;
            $this->info("Processing specific tables: " . implode(', ', $tables) . "\n");
        } else {
            // Get all tables from the database
            $databaseName = $db->getDatabaseName();
            $tables = collect($db->select("SHOW TABLES"))->map(function ($table) use ($databaseName) {
                $key = "Tables_in_{$databaseName}";
                return $table->$key;
            })->toArray();
        }

        $totalFixed = 0;
        $tablesProcessed = 0;
        $results = [];

        foreach ($tables as $table) {
            // Skip migrations and other system tables
            if (in_array($table, ['migrations', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'])) {
                continue;
            }

            try {
                // Check if table has both created_at and updated_at columns
                $hasCreatedAt = Schema::hasColumn($table, 'created_at');
                $hasUpdatedAt = Schema::hasColumn($table, 'updated_at');

                if (!$hasCreatedAt || !$hasUpdatedAt) {
                    continue;
                }

                // Count rows with NULL updated_at
                $nullCount = $db->table($table)
                    ->whereNull('updated_at')
                    ->whereNotNull('created_at')
                    ->count();

                if ($nullCount > 0) {
                    $this->line("Processing: <fg=cyan>{$table}</> (<fg=yellow>{$nullCount}</> rows)");

                    if (!$dryRun) {
                        // Update rows where updated_at is NULL
                        $affected = $db->table($table)
                            ->whereNull('updated_at')
                            ->whereNotNull('created_at')
                            ->update([
                                'updated_at' => $db->raw('created_at')
                            ]);

                        $this->info("  ✓ Fixed {$affected} rows");
                        $totalFixed += $affected;
                    } else {
                        $this->comment("  → Would fix {$nullCount} rows");
                        $totalFixed += $nullCount;
                    }

                    $tablesProcessed++;
                    $results[] = [
                        'table' => $table,
                        'rows' => $nullCount
                    ];
                }
            } catch (\Exception $e) {
                $this->error("✗ Error processing {$table}: {$e->getMessage()}");
            }
        }

        // Display summary
        $this->newLine();
        $this->info("=== Summary ===");
        $this->table(
            ['Tables Processed', 'Total Rows ' . ($dryRun ? 'To Fix' : 'Fixed')],
            [[$tablesProcessed, $totalFixed]]
        );

        if (!empty($results)) {
            $this->newLine();
            $this->info("Detailed breakdown:");
            $this->table(['Table', 'Rows'], $results);
        }

        if ($dryRun) {
            $this->newLine();
            $this->warn("This was a DRY RUN. Run without --dry-run to apply changes.");
        } else {
            $this->newLine();
            $this->info("Done!");
        }

        return 0;
    }
}
