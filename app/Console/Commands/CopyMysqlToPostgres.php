<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Laravel\Nightwatch\Facades\Nightwatch;
use Throwable;

/**
 * Copies every row from the MySQL source to the PostgreSQL target using
 * plain SQL — no pgloader, no Docker, nothing beyond what a "php artisan ..."
 * command console can run. Built for platforms (Laravel Cloud, and similar
 * managed PaaS) where a separate pgloader container cannot be launched and
 * the databases are not reachable from outside the platform.
 *
 * Foreign keys are handled automatically around the load: "db:pg-constraints
 * dump" + "drop" run first (so the load isn't blocked by ordering or
 * orphans), then "restore" runs last — in a finally block, so it still runs
 * even if a table fails partway through, and the target is never left
 * without its constraints because a manual follow-up step got skipped.
 * dump/drop are skipped when the target currently has no constraints (e.g.
 * a fresh database) since there is nothing to snapshot yet; restore then
 * falls back to whatever dump was last saved to disk. Use
 * --skip-constraints to manage them yourself instead.
 *
 * Aborts on the first table that fails, on purpose: a partially loaded
 * database must never be mistaken for a complete one. Re-run from scratch
 * after fixing the cause.
 */
class CopyMysqlToPostgres extends Command
{
    protected $signature = 'db:copy-mysql-to-pgsql
                            {--source=mysql : Source connection}
                            {--target=pgsql : Target connection}
                            {--chunk=2000 : Rows per batch}
                            {--only= : Comma separated table names to copy (default: all)}
                            {--no-truncate : Do not truncate target tables first — they must already be empty}
                            {--skip-constraints : Do not touch foreign keys — caller is responsible for db:pg-constraints drop/restore}';

    protected $description = 'Copy all data from MySQL to PostgreSQL with plain SQL (no pgloader/Docker required)';

    private string $source;

    private string $target;

    public function handle(): int
    {
        // This command runs hundreds of thousands of rows through single,
        // wide, multi-value INSERT statements. Nightwatch captures the full
        // SQL text and bindings of every query it doesn't reject, and keeps
        // that in memory for the life of the process — on a copy this size
        // that alone exhausts PHP's memory limit before the run finishes.
        // Rejecting all queries up front is safe: this command has its own
        // progress reporting, so nothing is lost by opting it out.
        if (class_exists(Nightwatch::class)) {
            Nightwatch::rejectQueries(fn () => true);
        }

        $this->source = $this->option('source');
        $this->target = $this->option('target');
        $chunkSize = (int) $this->option('chunk');

        if (DB::connection($this->source)->getDriverName() !== 'mysql') {
            $this->error("Connection [{$this->source}] is not MySQL.");

            return self::FAILURE;
        }

        if (DB::connection($this->target)->getDriverName() !== 'pgsql') {
            $this->error("Connection [{$this->target}] is not PostgreSQL.");

            return self::FAILURE;
        }

        $tables = $this->tablesToCopy();

        if ($tables === []) {
            $this->error('No tables to copy.');

            return self::FAILURE;
        }

        $this->info('Copying '.count($tables).' table(s) from ['.$this->source.'] to ['.$this->target.'].');
        $this->newLine();

        $manageConstraints = ! $this->option('skip-constraints');
        $droppedConstraints = false;

        if ($manageConstraints) {
            $droppedConstraints = $this->dropConstraintsIfAny();
        }

        $started = microtime(true);
        $totalRows = 0;
        $totalTables = count($tables);
        $result = self::SUCCESS;

        try {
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

                    $result = self::FAILURE;

                    return $result;
                }
            }

            $this->newLine();
            $this->components->info('Resetting sequences');
            $this->resetSequences();

            $elapsed = round(microtime(true) - $started, 1);
            $this->newLine();
            $this->info("Done: {$totalRows} row(s) across ".count($tables)." table(s) in {$elapsed}s.");

            return $result;
        } finally {
            // Runs even on failure/abort above: a target left with no
            // foreign keys because a manual restore step was forgotten is
            // exactly the bug this whole block exists to prevent.
            if ($manageConstraints && $droppedConstraints) {
                $this->newLine();
                $this->restoreConstraints();
            } elseif ($manageConstraints) {
                $this->line('No constraints were dropped (target had none to snapshot) — skipping restore. Run "php artisan db:pg-constraints restore" manually if a dump exists.');
            } else {
                $this->line('--skip-constraints: run "php artisan db:pg-constraints restore" yourself when ready.');
            }

            $this->line('Then: php artisan db:verify-migration, then php artisan db:set-realtime-sync-defaults.');
        }
    }

    /**
     * Dumps then drops the target's current foreign keys, so the bulk load
     * below is not blocked by insertion order or pre-existing orphans.
     * Skipped when the target has none — a fresh/empty database has nothing
     * to snapshot, and "dump" would only fail loudly for no reason.
     */
    private function dropConstraintsIfAny(): bool
    {
        $count = DB::connection($this->target)->selectOne("
            SELECT count(*) AS c
            FROM pg_constraint con
            JOIN pg_class rel ON rel.oid = con.conrelid
            JOIN pg_namespace nsp ON nsp.oid = rel.relnamespace
            WHERE con.contype = 'f' AND nsp.nspname = 'public'
        ")->c;

        if ($count == 0) {
            $this->line('No foreign keys currently on the target — nothing to dump/drop.');

            return false;
        }

        $this->components->info("Dumping and dropping {$count} foreign key(s) on [{$this->target}]");
        $this->call('db:pg-constraints', ['action' => 'dump', '--connection' => $this->target]);
        $this->call('db:pg-constraints', ['action' => 'drop', '--connection' => $this->target]);
        $this->newLine();

        return true;
    }

    private function restoreConstraints(): void
    {
        $this->components->info("Restoring foreign key(s) on [{$this->target}]");
        $this->call('db:pg-constraints', ['action' => 'restore', '--connection' => $this->target]);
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

        // Columns the source still carries but the migrated schema deliberately
        // dropped — e.g. surrogate `id` on pivot tables that predate
        // 2026_06_01_000000_remove_id_from_pivot_tables. Skip them rather than
        // fail the insert. Warned per table, never silent: run
        // storage/column_diff.php first and confirm every name here is one the
        // target is meant to be without (a genuinely missing column belongs in
        // a migration, not here).
        $sourceOnly = array_keys(array_diff_key($sourceTypes, $targetTypes));

        if ($sourceOnly !== []) {
            $this->warn(sprintf(
                '  %s %s: source column(s) absent from target, not copied: %s',
                $progress, $table, implode(', ', $sourceOnly)
            ));
        }

        // A wide table (e.g. receipts at 41 columns) can exceed the bound
        // parameter limit before it reaches the requested row count — this
        // is exactly what failed on the first run of this command. Shrink
        // the chunk to whatever the column count actually allows.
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

        // A big table needs many chunks (receipt_items is ~135 at its
        // auto-sized chunk width), and the per-table summary line only
        // prints once the whole table is done — silent for however long that
        // takes. Print in-flight progress for any table that needs more than
        // a handful of chunks, roughly every 10% of it.
        $expectedChunks = (int) ceil($total / $chunkSize);
        $progressEvery = max(1, intdiv($expectedChunks, 10));
        $chunkNumber = 0;

        $insert = function (array $rows) use ($table, $targetTypes, $progress, $total, $expectedChunks, $progressEvery, &$copied, &$chunkNumber) {
            $transformed = array_map(
                fn ($row) => $this->transformRow((array) $row, $targetTypes, $table),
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
            // chunkById re-queries WHERE id > lastId each batch, so it stays
            // correct even though PHP is looping over a live connection —
            // works for both integer and ULID/string primary keys.
            $query->chunkById($chunkSize, fn ($rows) => $insert($rows->all()), 'id');
        } else {
            // Pivot tables in this schema have no id column. Plain offset
            // chunking is fine here: the source is not being written to
            // during a migration, and these tables are small.
            $query->chunk($chunkSize, fn ($rows) => $insert($rows->all()));
        }

        return $copied;
    }

    /**
     * Applies only the transformations known to be necessary, derived from
     * the target column's actual type rather than hardcoded per table:
     *
     *  - MySQL's zero-date ('0000-00-00...') has no PostgreSQL equivalent.
     *  - A boolean target column rejects MySQL's tinyint(1) 0/1 integers.
     *  - A json/jsonb target column rejects ''— this is the same class of
     *    bug found in notifications.data (source was plain text, could in
     *    principle hold ''); handled generally rather than as a special case.
     *  - print_receipt_cache.status is the one genuine one-off: MySQL's
     *    placeholder for an invalid enum value under non-strict mode ('')
     *    is not a member of its own enum and violates PostgreSQL's CHECK.
     *    NULL is its faithful representation (see POSTGRESQL_MIGRATION.md §5).
     *  - inventory_transactions.type: TransactionTypeEnum (Spatie\Enum) is
     *    backed by integers (In=1, Out=2, Adjustment=3) and the app's
     *    Eloquent cast writes ->value (the integer) on every save — no code
     *    path writes the string label. MySQL's enum column just happens to
     *    accept that integer as a 1-based positional index and silently
     *    stores/returns the matching string instead, so the source rows
     *    read back here carry the label ('in'/'out'/'adjustment') even
     *    though the integer is the actual contract. Converted back to the
     *    integer (as a string, since the target column is varchar) so
     *    copied history matches how the live app writes this column.
     *
     * Everything else passes through unchanged — Laravel's query builder
     * already handles normal scalar-to-column binding correctly.
     */
    private function transformRow(array $row, array $targetTypes, string $table): array
    {
        // Drop any source column the target does not have (see copyTable) so
        // the INSERT column list matches the destination table exactly.
        $row = array_intersect_key($row, $targetTypes);

        foreach ($row as $column => $value) {
            $type = $targetTypes[$column] ?? null;

            if ($value === null || $type === null) {
                continue;
            }

            if (is_string($value) && str_starts_with($value, '0000-00-00')
                && in_array($type, ['date', 'timestamp without time zone', 'timestamp with time zone'], true)) {
                $row[$column] = null;

                continue;
            }

            // MySQL stores booleans as tinyint(1) and returns 0/1; PostgreSQL
            // will not implicitly cast an integer parameter to boolean.
            if ($type === 'boolean' && (is_int($value) || (is_string($value) && is_numeric($value)))) {
                $row[$column] = (int) $value !== 0;

                continue;
            }

            if ($value === '' && in_array($type, ['json', 'jsonb'], true)) {
                $row[$column] = null;

                continue;
            }

            if ($table === 'print_receipt_cache' && $column === 'status' && $value === '') {
                $row[$column] = null;
            }

            if ($table === 'inventory_transactions' && $column === 'type') {
                $row[$column] = match ((string) $value) {
                    'in' => '1',
                    'out' => '2',
                    'adjustment' => '3',
                    default => $value,
                };
            }
        }

        return $row;
    }

    /**
     * @return array<string, string> column name => data_type
     */
    private function columnTypes(string $connection, string $table): array
    {
        $driver = DB::connection($connection)->getDriverName();

        // Aliased explicitly: MySQL 8 returns information_schema columns
        // uppercased, which breaks property access on the result objects.
        $rows = $driver === 'pgsql'
            ? DB::connection($connection)->select(
                'SELECT column_name AS column_name, data_type AS data_type FROM information_schema.columns WHERE table_schema = ? AND table_name = ?',
                ['public', $table]
            )
            : DB::connection($connection)->select(
                'SELECT column_name AS column_name, data_type AS data_type FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ?',
                [$table]
            );

        $types = [];

        foreach ($rows as $row) {
            $types[$row->column_name] = $row->data_type;
        }

        return $types;
    }

    /**
     * Mirrors pgloader's "Reset Sequences" step. Without this, the first
     * insert against any integer-identity table (permissions, imports,
     * exports, the Spatie tables — anything not keyed by ULID) throws a
     * duplicate key error, because every row here was inserted with its
     * original id and the sequence never advanced.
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
                'SELECT setval(%s, COALESCE((SELECT MAX(%s) FROM %s), 1), (SELECT MAX(%s) FROM %s) IS NOT NULL)',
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
