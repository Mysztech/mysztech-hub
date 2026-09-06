<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Read-only audit of data that violates constraints the database has never
 * enforced.
 *
 * MySQL ran with FOREIGN_KEY_CHECKS=0 set on every connection, so declared
 * foreign keys were decorative. PostgreSQL has no equivalent escape hatch, so
 * any constraint listed here is created as NOT VALID during the migration:
 * existing rows are kept exactly as they are, while new writes are enforced.
 *
 * Re-run after cleaning up an orphan set to see whether its constraint can be
 * promoted with VALIDATE CONSTRAINT.
 *
 * Makes no writes. Safe to run against production.
 */
class AuditDatabaseIntegrity extends Command
{
    protected $signature = 'db:audit-integrity
                            {--connection=mysql : Connection to audit; must be a MySQL one}
                            {--orphans-only : Skip the null and duplicate checks}';

    protected $description = 'Report rows that would violate foreign key, not-null and unique constraints under PostgreSQL';

    /** Connection under audit — set once so every query targets the same database. */
    private string $connection;

    public function handle(): int
    {
        $this->connection = $this->option('connection');

        $driver = DB::connection($this->connection)->getDriverName();

        if ($driver !== 'mysql') {
            $this->error("This audit introspects MySQL's information_schema; connection [{$this->connection}] uses [{$driver}].");
            $this->line('Pass --connection=mysql, or point it at the MySQL source database.');

            return self::FAILURE;
        }

        $this->info('Auditing '.DB::connection($this->connection)->getDatabaseName().' — read-only, no changes will be made.');
        $this->newLine();

        $violations = $this->auditForeignKeys();

        if (! $this->option('orphans-only')) {
            $violations += $this->auditNotNull();
            $violations += $this->auditUnique();
        }

        $this->newLine();

        if ($violations === 0) {
            $this->info('Clean — no constraint violations found. Every constraint can be created and validated normally.');

            return self::SUCCESS;
        }

        $this->warn("{$violations} constraint(s) have violating rows; these are created as NOT VALID so no data is lost.");
        $this->line('Nothing is deleted. Clean up an orphan set later, then VALIDATE CONSTRAINT to promote it.');

        // Not a failure: violations are expected and handled by design.
        return self::SUCCESS;
    }

    /**
     * Every declared FK, counting child rows whose parent is missing.
     */
    private function auditForeignKeys(): int
    {
        $this->components->info('Foreign keys');

        $keys = DB::connection($this->connection)->select('
            SELECT
                kcu.constraint_name AS constraint_name,
                kcu.table_name AS table_name,
                kcu.column_name AS column_name,
                kcu.referenced_table_name AS referenced_table_name,
                kcu.referenced_column_name AS referenced_column_name
            FROM information_schema.key_column_usage kcu
            WHERE kcu.table_schema = DATABASE()
              AND kcu.referenced_table_name IS NOT NULL
            ORDER BY kcu.table_name, kcu.constraint_name, kcu.ordinal_position
        ');

        $rows = [];
        $violations = 0;
        $total = count($keys);

        $this->line("  Checking {$total} foreign key(s)...");

        foreach ($keys as $i => $key) {
            $this->reportProgress($i + 1, $total, $key->table_name.'.'.$key->column_name);

            // A NULL child value is an absent relationship, not an orphan, so
            // it is excluded — PostgreSQL treats it the same way.
            $count = DB::connection($this->connection)->table($key->table_name.' as child')
                ->leftJoin(
                    $key->referenced_table_name.' as parent',
                    'child.'.$key->column_name,
                    '=',
                    'parent.'.$key->referenced_column_name
                )
                ->whereNotNull('child.'.$key->column_name)
                ->whereNull('parent.'.$key->referenced_column_name)
                ->count();

            if ($count === 0) {
                continue;
            }

            $violations++;
            $rows[] = [
                $key->table_name.'.'.$key->column_name,
                '→ '.$key->referenced_table_name.'.'.$key->referenced_column_name,
                number_format($count),
            ];

        }

        if ($rows === []) {
            $this->line('  No orphaned rows across '.count($keys).' foreign keys.');
        } else {
            $this->table(['Child', 'Parent', 'Orphans'], $rows);
        }

        return $violations;
    }

    /**
     * NOT NULL columns holding NULL — possible where writes bypassed checks.
     */
    private function auditNotNull(): int
    {
        $this->components->info('NOT NULL columns');

        $columns = DB::connection($this->connection)->select("
            SELECT table_name AS table_name, column_name AS column_name
            FROM information_schema.columns
            WHERE table_schema = DATABASE()
              AND is_nullable = 'NO'
              AND column_key != 'PRI'
        ");

        $rows = [];
        $total = count($columns);

        $this->line("  Checking {$total} column(s)...");

        foreach ($columns as $i => $column) {
            $this->reportProgress($i + 1, $total, $column->table_name.'.'.$column->column_name);

            $count = DB::connection($this->connection)->table($column->table_name)
                ->whereNull($column->column_name)
                ->count();

            if ($count > 0) {
                $rows[] = [$column->table_name.'.'.$column->column_name, number_format($count)];
            }
        }

        if ($rows === []) {
            $this->line('  No NULLs in NOT NULL columns.');
        } else {
            $this->table(['Column', 'NULL rows'], $rows);
        }

        return count($rows);
    }

    /**
     * Unique indexes with duplicate values.
     */
    private function auditUnique(): int
    {
        $this->components->info('Unique indexes');

        $indexes = DB::connection($this->connection)->select('
            SELECT
                table_name AS table_name,
                index_name AS index_name,
                GROUP_CONCAT(column_name ORDER BY seq_in_index) AS columns
            FROM information_schema.statistics
            WHERE table_schema = DATABASE()
              AND non_unique = 0
            GROUP BY table_name, index_name
        ');

        $rows = [];
        $total = count($indexes);

        $this->line("  Checking {$total} index(es)...");

        foreach ($indexes as $i => $index) {
            $this->reportProgress($i + 1, $total, $index->table_name.'.'.$index->index_name);

            $columns = explode(',', $index->columns);

            // Rows where any part of the key is NULL are exempt from
            // uniqueness in both engines.
            $query = DB::connection($this->connection)->table($index->table_name)->select($columns);

            foreach ($columns as $column) {
                $query->whereNotNull($column);
            }

            $duplicates = $query->groupBy($columns)
                ->havingRaw('COUNT(*) > 1')
                ->get()
                ->count();

            if ($duplicates > 0) {
                $rows[] = [
                    $index->table_name.' ('.$index->columns.')',
                    $index->index_name,
                    number_format($duplicates),
                ];
            }
        }

        if ($rows === []) {
            $this->line('  No duplicate values in unique indexes.');
        } else {
            $this->table(['Table (columns)', 'Index', 'Duplicate keys'], $rows);
        }

        return count($rows);
    }

    /**
     * A one-line-per-item audit over 150-250+ checks would drown the results
     * in noise, so progress is printed every 20 items rather than every one —
     * enough to show the run is moving and roughly how far along it is.
     */
    private function reportProgress(int $current, int $total, string $label, int $every = 20): void
    {
        if ($current === $total || $current % $every === 0) {
            $this->line("    [{$current}/{$total}] {$label}");
        }
    }
}
