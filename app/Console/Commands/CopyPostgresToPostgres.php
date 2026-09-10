<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Copies every row from one PostgreSQL database to another using plain SQL —
 * no pg_dump, no Docker, nothing beyond what a "php artisan ..." command can
 * run. Built for platforms (Laravel Cloud and similar managed PaaS) where the
 * databases are not reachable from outside the platform and a separate dump
 * tool cannot be launched.
 *
 * Configure the source in config/database.php under the "pgsql_source"
 * connection (DB_PG_SOURCE_* env vars); the "pgsql" connection is the target.
 *
 * Run "php artisan db:pg-constraints drop" before this and
 * "php artisan db:pg-constraints restore" after — this command does not touch
 * constraints itself.
 *
 * Aborts on the first table that fails, on purpose: a partially loaded
 * database must never be mistaken for a complete one. Re-run from scratch
 * after fixing the cause.
 */
class CopyPostgresToPostgres extends Command
{
    protected $signature = 'db:copy-pgsql-to-pgsql
                            {--source=pgsql_source : Source connection}
                            {--target=pgsql : Target connection}
                            {--chunk=2000 : Rows per batch}
                            {--only= : Comma separated table names to copy (default: all)}
                            {--no-truncate : Do not truncate target tables first — they must already be empty}';

    protected $description = 'Copy all data from one PostgreSQL database to another with plain SQL (no pg_dump/Docker required)';

    private string $source;

    private string $target;

    public function handle(): int
    {
        $this->source = $this->option('source');
        $this->target = $this->option('target');
        $chunkSize = (int) $this->option('chunk');

        if (DB::connection($this->source)->getDriverName() !== 'pgsql') {
            $this->error("Connection [{$this->source}] is not PostgreSQL.");

            return self::FAILURE;
        }

        if (DB::connection($this->target)->getDriverName() !== 'pgsql') {
            $this->error("Connection [{$this->target}] is not PostgreSQL.");

            return self::FAILURE;
        }

        if ($this->sameDatabase()) {
            $this->error("Source [{$this->source}] and target [{$this->target}] point at the same database (same host, port and dbname).");
            $this->error('Set the DB_PG_SOURCE_* env vars to the database you want to copy FROM.');

            return self::FAILURE;
        }

        $tables = $this->tablesToCopy();

        if ($tables === []) {
            $this->error('No tables to copy.');

            return self::FAILURE;
        }

        $this->info('Copying '.count($tables).' table(s) from ['.$this->source.'] to ['.$this->target.'].');
        $this->newLine();

        $started = microtime(true);
        $totalRows = 0;
        $totalTables = count($tables);

        foreach ($tables as $i => $table) {
            $progress = '['.($i + 1).'/'.$totalTables.']';

            try {
                $rows = $this->copyTable($table, $chunkSize, $progress);
                $totalRows += $rows;
                $this->line('  '.str_pad($progress, 10).str_pad($table, 40).' '.number_format($rows).' row(s)');
            } catch (Throwable $e) {
                // Stop rather than continue to the next table: a database
                // that is half-copied must never be reported as migrated.
                $this->newLine();
                $this->error("FAILED on table [{$table}] {$progress}: ".$e->getMessage());
                $this->error('Stopped. No further tables were copied. Fix the cause and re-run from scratch.');

                return self::FAILURE;
            }
        }

        $this->newLine();
        $this->components->info('Resetting sequences');
        $this->resetSequences();

        $elapsed = round(microtime(true) - $started, 1);
        $this->newLine();
        $this->info("Done: {$totalRows} row(s) across ".count($tables)." table(s) in {$elapsed}s.");
        $this->line('Next: php artisan db:pg-constraints restore, then php artisan db:verify-migration.');

        return self::SUCCESS;
    }

    private function sameDatabase(): bool
    {
        $s = DB::connection($this->source)->getConfig();
        $t = DB::connection($this->target)->getConfig();

        return ($s['host'] ?? null) === ($t['host'] ?? null)
            && (string) ($s['port'] ?? '') === (string) ($t['port'] ?? '')
            && ($s['database'] ?? null) === ($t['database'] ?? null);
    }

    /**
     * @return array<int, string>
     */
    private function tablesToCopy(): array
    {
        $only = $this->option('only');

        if ($only) {
            return array_map('trim', explode(',', $only));
        }

        $tables = array_map(
            fn ($table) => $table['name'],
            DB::connection($this->source)->getSchemaBuilder()->getTables()
        );

        // Laravel owns the target's copy; loading the source's would overwrite
        // the record of what has actually run against the target.
        $tables = array_values(array_diff($tables, ['migrations']));

        sort($tables);

        return $tables;
    }

    /** PostgreSQL (and the pgsql PDO driver) rejects more than this many bound parameters in one statement. */
    private const MAX_BOUND_PARAMS = 65535;

    private function copyTable(string $table, int $requestedChunkSize, string $progress = ''): int
    {
        $targetTypes = $this->columnTypes($this->target, $table);
        $sourceTypes = $this->columnTypes($this->source, $table);

        // Columns the source still carries but the target's schema does not.
        // Skip them rather than fail the insert. Warned per table, never
        // silent: a genuinely missing column belongs in a migration, not here.
        $sourceOnly = array_keys(array_diff_key($sourceTypes, $targetTypes));

        if ($sourceOnly !== []) {
            $this->warn(sprintf(
                '  %s %s: source column(s) absent from target, not copied: %s',
                $progress, $table, implode(', ', $sourceOnly)
            ));
        }

        // A wide table can exceed the bound parameter limit before it reaches
        // the requested row count — shrink the chunk to whatever the column
        // count actually allows.
        $columns = max(count($targetTypes), 1);
        $chunkSize = max(1, min($requestedChunkSize, intdiv(self::MAX_BOUND_PARAMS, $columns)));

        if (! $this->option('no-truncate')) {
            DB::connection($this->target)->statement(
                'TRUNCATE TABLE '.$this->quote($table).' RESTART IDENTITY'
            );
        }

        $total = DB::connection($this->source)->table($table)->count();

        if ($total === 0) {
            return 0;
        }

        $hasId = array_key_exists('id', $sourceTypes);
        $orderColumn = $hasId ? 'id' : array_key_first($sourceTypes);
        $copied = 0;

        // The per-table summary line only prints once the whole table is done.
        // Print in-flight progress for any table that needs more than a
        // handful of chunks, roughly every 10% of it.
        $expectedChunks = (int) ceil($total / $chunkSize);
        $progressEvery = max(1, intdiv($expectedChunks, 10));
        $chunkNumber = 0;

        $insert = function (array $rows) use ($table, $targetTypes, $progress, $total, $expectedChunks, $progressEvery, &$copied, &$chunkNumber) {
            $transformed = array_map(
                fn ($row) => $this->transformRow((array) $row, $targetTypes),
                $rows
            );

            DB::connection($this->target)->table($table)->insert($transformed);
            $copied += count($transformed);
            $chunkNumber++;

            if ($expectedChunks > 10 && ($chunkNumber % $progressEvery === 0 || $copied >= $total)) {
                $this->line(sprintf('    %s %s: %s/%s rows', $progress, $table, number_format($copied), number_format($total)));
            }
        };

        $query = DB::connection($this->source)->table($table)->orderBy($orderColumn);

        if ($hasId) {
            // chunkById re-queries WHERE id > lastId each batch — correct for
            // both integer and ULID/string primary keys.
            $query->chunkById($chunkSize, fn ($rows) => $insert($rows->all()), 'id');
        } else {
            // Pivot tables have no id column. Plain offset chunking is fine:
            // the source is not being written to during a migration and these
            // tables are small.
            $query->chunk($chunkSize, fn ($rows) => $insert($rows->all()));
        }

        return $copied;
    }

    /**
     * Drops any source column the target does not have so the INSERT column
     * list matches the destination exactly. Everything else passes through
     * unchanged — both sides are PostgreSQL, so no type coercion is needed.
     */
    private function transformRow(array $row, array $targetTypes): array
    {
        return array_intersect_key($row, $targetTypes);
    }

    /**
     * @return array<string, string> column name => data_type
     */
    private function columnTypes(string $connection, string $table): array
    {
        $rows = DB::connection($connection)->select(
            'SELECT column_name AS column_name, data_type AS data_type FROM information_schema.columns WHERE table_schema = ? AND table_name = ?',
            ['public', $table]
        );

        $types = [];

        foreach ($rows as $row) {
            $types[$row->column_name] = $row->data_type;
        }

        return $types;
    }

    /**
     * Without this, the first insert against any integer-identity table
     * (permissions, imports, exports, the Spatie tables — anything not keyed
     * by ULID) throws a duplicate key error, because every row here was
     * inserted with its original id and the sequence never advanced.
     */
    private function resetSequences(): void
    {
        $rows = DB::connection($this->target)->select("
            SELECT tab.relname AS table_name, col.attname AS column_name, seq.relname AS sequence_name
            FROM pg_class seq
            JOIN pg_depend d ON d.objid = seq.oid AND d.deptype = 'a'
            JOIN pg_class tab ON tab.oid = d.refobjid
            JOIN pg_attribute col ON col.attrelid = tab.oid AND col.attnum = d.refobjsubid
            WHERE seq.relkind = 'S'
        ");

        foreach ($rows as $row) {
            DB::connection($this->target)->statement(sprintf(
                "SELECT setval(%s, COALESCE((SELECT MAX(%s) FROM %s), 1), (SELECT MAX(%s) FROM %s) IS NOT NULL)",
                DB::connection($this->target)->getPdo()->quote($row->sequence_name),
                $this->quote($row->column_name),
                $this->quote($row->table_name),
                $this->quote($row->column_name),
                $this->quote($row->table_name)
            ));
        }

        $this->line('  '.count($rows).' sequence(s) reset.');
    }

    private function quote(string $identifier): string
    {
        return '"'.str_replace('"', '""', $identifier).'"';
    }
}
