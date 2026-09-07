<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Manages PostgreSQL foreign keys around a bulk data load.
 *
 * The MySQL source ran with FOREIGN_KEY_CHECKS=0, so it contains rows that
 * violate its own declared foreign keys. Policy for this migration is that no
 * data is deleted, so those rows must load as-is.
 *
 * The sequence is: dump (record the definitions) -> drop -> load -> restore.
 * restore re-adds every constraint as NOT VALID (accepting existing rows
 * unconditionally) and then attempts to VALIDATE each one. Constraints whose
 * data is clean are promoted to fully valid; the rest stay NOT VALID, which
 * still enforces every new insert and update. Nothing is deleted either way.
 */
class PgConstraints extends Command
{
    protected $signature = 'db:pg-constraints
                            {action : dump, drop, restore or status}
                            {--connection=pgsql : PostgreSQL connection to operate on}';

    protected $description = 'Dump, drop and restore PostgreSQL foreign keys around a bulk data load';

    /** Where the definitions are parked between drop and restore. */
    private const DUMP_PATH = 'app/migration/foreign-keys.json';

    public function handle(): int
    {
        $connection = $this->option('connection');

        if (DB::connection($connection)->getDriverName() !== 'pgsql') {
            $this->error("Connection [{$connection}] is not PostgreSQL.");

            return self::FAILURE;
        }

        return match ($this->argument('action')) {
            'dump' => $this->dump($connection),
            'drop' => $this->drop($connection),
            'restore' => $this->restore($connection),
            'status' => $this->status($connection),
            default => $this->invalidAction(),
        };
    }

    private function invalidAction(): int
    {
        $this->error('Action must be one of: dump, drop, restore, status.');

        return self::FAILURE;
    }

    /**
     * Record every foreign key so it can be recreated verbatim after the load.
     */
    private function dump(string $connection): int
    {
        $constraints = $this->currentConstraints($connection);

        if ($constraints === []) {
            $this->warn('No foreign keys found — nothing dumped. Has the schema been migrated?');

            return self::FAILURE;
        }

        $path = storage_path(self::DUMP_PATH);

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        file_put_contents($path, json_encode($constraints, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $this->info(count($constraints).' foreign key(s) written to '.$path);

        return self::SUCCESS;
    }

    /**
     * Drop all foreign keys so the load is not blocked by ordering or orphans.
     */
    private function drop(string $connection): int
    {
        $path = storage_path(self::DUMP_PATH);

        if (! file_exists($path)) {
            $this->error('No dump found. Run "db:pg-constraints dump" first — dropping without it is unrecoverable.');

            return self::FAILURE;
        }

        $constraints = $this->currentConstraints($connection);
        $total = count($constraints);

        foreach ($constraints as $i => $constraint) {
            DB::connection($connection)->statement(sprintf(
                'ALTER TABLE %s DROP CONSTRAINT %s',
                $this->quote($constraint['table']),
                $this->quote($constraint['name'])
            ));

            $this->reportProgress($i + 1, $total, $constraint['table'].'.'.$constraint['name']);
        }

        $this->info($total.' foreign key(s) dropped.');

        return self::SUCCESS;
    }

    /**
     * Re-add every constraint as NOT VALID, then promote the ones whose data
     * turns out to be clean.
     */
    private function restore(string $connection): int
    {
        $path = storage_path(self::DUMP_PATH);

        if (! file_exists($path)) {
            $this->error('No dump found at '.$path);

            return self::FAILURE;
        }

        $constraints = json_decode(file_get_contents($path), true);
        $existing = array_column($this->currentConstraints($connection), 'name');

        // NOT VALID skips the scan of existing rows, so this is fast and cannot
        // fail on the orphans the MySQL source is known to contain.
        $added = 0;
        $total = count($constraints);

        foreach ($constraints as $i => $constraint) {
            if (in_array($constraint['name'], $existing, true)) {
                continue;
            }

            DB::connection($connection)->statement(sprintf(
                'ALTER TABLE %s ADD CONSTRAINT %s %s NOT VALID',
                $this->quote($constraint['table']),
                $this->quote($constraint['name']),
                $constraint['definition']
            ));

            $added++;
            $this->reportProgress($i + 1, $total, $constraint['table'].'.'.$constraint['name']);
        }

        $this->info("{$added} foreign key(s) re-added as NOT VALID.");
        $this->newLine();

        // Now find out which ones the data actually satisfies. Unlike the
        // steps above, this one genuinely takes real time — VALIDATE
        // CONSTRAINT scans every existing row in the table — so each attempt
        // is reported as it happens rather than throttled, both so a slow
        // table (receipts, receipt_items) is visible while it runs and so the
        // outcome of each is known immediately rather than only in a summary
        // at the end. A failure here is expected and is left in place, never
        // resolved by deleting rows.
        $this->components->info("Validating {$total} constraint(s) — this is the slow step on large tables");

        $validated = 0;
        $violated = [];

        foreach ($constraints as $i => $constraint) {
            $label = $constraint['table'].'.'.$constraint['name'];
            $startedAt = microtime(true);

            try {
                DB::connection($connection)->statement(sprintf(
                    'ALTER TABLE %s VALIDATE CONSTRAINT %s',
                    $this->quote($constraint['table']),
                    $this->quote($constraint['name'])
                ));

                $validated++;
                $this->line(sprintf(
                    '  [%d/%d] %s ... ok (%.1fs)',
                    $i + 1, $total, $label, microtime(true) - $startedAt
                ));
            } catch (\Throwable $e) {
                $violated[] = $label;
                $this->line(sprintf(
                    '  [%d/%d] %s ... NOT VALID, kept as-is (%.1fs)',
                    $i + 1, $total, $label, microtime(true) - $startedAt
                ));
            }
        }

        $this->newLine();
        $this->info("{$validated} constraint(s) fully validated.");

        if ($violated !== []) {
            $this->warn(count($violated).' constraint(s) remain NOT VALID (existing orphans kept, new writes still enforced):');

            foreach ($violated as $name) {
                $this->line('  • '.$name);
            }
        }

        return self::SUCCESS;
    }

    /**
     * How many constraints are present, and how many are still unvalidated.
     */
    private function status(string $connection): int
    {
        $rows = DB::connection($connection)->select("
            SELECT
                rel.relname AS table_name,
                con.conname AS name,
                con.convalidated AS validated
            FROM pg_constraint con
            JOIN pg_class rel ON rel.oid = con.conrelid
            JOIN pg_namespace nsp ON nsp.oid = rel.relnamespace
            WHERE con.contype = 'f' AND nsp.nspname = 'public'
            ORDER BY con.convalidated, rel.relname, con.conname
        ");

        $notValid = array_values(array_filter($rows, fn ($row) => ! $row->validated));

        $this->info(count($rows).' foreign key(s); '.count($notValid).' NOT VALID.');

        foreach ($notValid as $row) {
            $this->line('  • '.$row->table_name.'.'.$row->name);
        }

        return self::SUCCESS;
    }

    /**
     * @return array<int, array{name: string, table: string, definition: string}>
     */
    private function currentConstraints(string $connection): array
    {
        $rows = DB::connection($connection)->select("
            SELECT
                con.conname AS name,
                rel.relname AS table_name,
                pg_get_constraintdef(con.oid) AS definition
            FROM pg_constraint con
            JOIN pg_class rel ON rel.oid = con.conrelid
            JOIN pg_namespace nsp ON nsp.oid = rel.relnamespace
            WHERE con.contype = 'f' AND nsp.nspname = 'public'
            ORDER BY rel.relname, con.conname
        ");

        return array_map(fn ($row) => [
            'name' => $row->name,
            'table' => $row->table_name,
            // pg_get_constraintdef already yields "FOREIGN KEY (...) REFERENCES
            // ... ON DELETE ...", including any NOT VALID marker, which is
            // stripped so restore controls validity explicitly.
            'definition' => trim(str_replace('NOT VALID', '', $row->definition)),
        ], $rows);
    }

    private function quote(string $identifier): string
    {
        return '"'.str_replace('"', '""', $identifier).'"';
    }

    /**
     * These loops are fast per item (unlike VALIDATE CONSTRAINT above), so a
     * line for every one of ~150 constraints would be noise — printed every
     * 20 instead, enough to show the run is progressing.
     */
    private function reportProgress(int $current, int $total, string $label, int $every = 20): void
    {
        if ($current === $total || $current % $every === 0) {
            $this->line("    [{$current}/{$total}] {$label}");
        }
    }
}
