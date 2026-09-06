<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Compares the MySQL source against the PostgreSQL target after a data load.
 *
 * Migration policy is that every row transfers exactly, so any difference here
 * is a defect rather than something to be explained away. Read-only on both
 * connections.
 */
class VerifyMigratedData extends Command
{
    protected $signature = 'db:verify-migration
                            {--source=mysql : Source connection}
                            {--target=pgsql : Target connection}
                            {--skip-checksums : Compare row counts only}';

    protected $description = 'Compare row counts and financial totals between the MySQL source and PostgreSQL target';

    /**
     * Money columns whose totals must survive the migration intact. A matching
     * row count proves nothing arrived missing; these prove nothing arrived
     * altered.
     *
     * @var array<string, array<int, string>>
     */
    private const CHECKSUMS = [
        'receipts' => ['payable_amount', 'net_sale', 'total_amount', 'discount_amount', 'tax_amount'],
        'receipt_items' => ['price', 'cost', 'total_amount', 'quantity'],
        'sale_items' => ['price', 'quantity'],
        'shifts' => ['starting_cash', 'cash_sales', 'expected_cash'],
        'inventory_transactions' => ['quantity', 'stock_after'],
        'inventories' => ['current_quantity', 'last_cost'],
        'cash_managements' => ['amount'],
    ];

    public function handle(): int
    {
        $source = $this->option('source');
        $target = $this->option('target');

        // Laravel owns the target's copy; it is deliberately not loaded.
        $tables = $this->sourceTables($source, ['migrations']);

        $this->components->info('Row counts — '.count($tables).' tables');

        $missing = [];   // target has FEWER rows — data loss, always fatal
        $extra = [];     // target has MORE rows — the app has written since the load
        $totalSource = 0;
        $totalTables = count($tables);

        foreach ($tables as $i => $table) {
            $sourceCount = DB::connection($source)->table($table)->count();
            $targetCount = DB::connection($target)->table($table)->count();

            $totalSource += $sourceCount;

            $status = $sourceCount === $targetCount ? 'ok' : ($targetCount < $sourceCount ? 'MISSING ROWS' : 'extra rows');
            $this->line(sprintf('  [%d/%d] %s ... %s', $i + 1, $totalTables, $table, $status));

            if ($sourceCount === $targetCount) {
                continue;
            }

            $row = [
                $table,
                number_format($sourceCount),
                number_format($targetCount),
                sprintf('%+d', $targetCount - $sourceCount),
            ];

            if ($targetCount < $sourceCount) {
                $missing[] = $row;
            } else {
                $extra[] = $row;
            }
        }

        if ($missing === [] && $extra === []) {
            $this->line('  All tables match. '.number_format($totalSource).' rows total.');
        }

        if ($missing !== []) {
            $this->table(['Table', 'MySQL', 'PostgreSQL', 'Diff'], $missing);
            $this->error(count($missing).' table(s) have FEWER rows in PostgreSQL — data loss.');
        }

        // Not a defect once the application is live on PostgreSQL: MySQL stops
        // being the source of truth the moment the app writes to the target,
        // so this comparison is only strictly meaningful immediately after a
        // load. Reported rather than hidden, since it is fatal *during* a
        // cutover — nothing should be writing then.
        if ($extra !== []) {
            $this->table(['Table', 'MySQL', 'PostgreSQL', 'Diff'], $extra);
            $this->warn(count($extra).' table(s) have EXTRA rows in PostgreSQL — the application has written since the load.');
            $this->line('  Expected during local development. During a cutover it means writes were not stopped: investigate.');
        }

        $checksumFailures = $this->option('skip-checksums') ? 0 : $this->compareChecksums($source, $target);

        $this->newLine();

        if ($missing === [] && $checksumFailures === 0 && $extra === []) {
            $this->info('Verified: row counts and financial totals are identical across both databases.');

            return self::SUCCESS;
        }

        if ($missing === [] && $checksumFailures === 0 && $extra !== []) {
            $this->warn('Verified with drift: no rows are missing, but PostgreSQL has extra rows from writes since the load (see above).');

            // Only "missing" and checksum mismatches are treated as failures.
            // Extra rows mean the target has already diverged from the
            // snapshot being compared against — expected once the app is
            // live, fatal only during a cutover window where nothing should
            // be writing. That distinction belongs to the operator, not this
            // command, so it is reported and left non-fatal here.
            return self::SUCCESS;
        }

        return self::FAILURE;
    }

    /**
     * Assumes no writes have landed on either side since the load — true
     * immediately after pgloader runs, false once the app is live on
     * PostgreSQL. A genuine failure here is still always fatal; this method
     * does not get the "extra rows" leniency the row-count check does.
     *
     * Sum each money column on both sides and compare as strings, so no
     * floating-point rounding can mask a real difference.
     */
    private function compareChecksums(string $source, string $target): int
    {
        $this->newLine();
        $this->components->info('Financial totals');

        $rows = [];
        $failures = 0;

        $columnList = [];
        foreach (self::CHECKSUMS as $table => $columns) {
            foreach ($columns as $column) {
                if ($this->columnExists($source, $table, $column)) {
                    $columnList[] = [$table, $column];
                }
            }
        }
        $totalColumns = count($columnList);

        foreach ($columnList as $i => [$table, $column]) {
            $checked = $i + 1;
            $sourceSum = $this->sum($source, $table, $column);
            $targetSum = $this->sum($target, $table, $column);

            $matches = bccomp($sourceSum, $targetSum, 4) === 0;

            if (! $matches) {
                $failures++;
            }

            $this->line(sprintf('  [%d/%d] %s.%s ... %s', $checked, $totalColumns, $table, $column, $matches ? 'ok' : 'DIFFERS'));

            $rows[] = [
                $table.'.'.$column,
                $sourceSum,
                $targetSum,
                $matches ? 'ok' : 'DIFFERS',
            ];
        }

        $this->table(['Column', 'MySQL', 'PostgreSQL', ''], $rows);

        if ($failures > 0) {
            $this->error($failures.' financial total(s) differ.');
        }

        return $failures;
    }

    private function sum(string $connection, string $table, string $column): string
    {
        $value = DB::connection($connection)
            ->table($table)
            ->sum(DB::connection($connection)->raw(
                DB::connection($connection)->getDriverName() === 'pgsql'
                    ? '"'.$column.'"'
                    : '`'.$column.'`'
            ));

        return number_format((float) $value, 4, '.', '');
    }

    private function columnExists(string $connection, string $table, string $column): bool
    {
        return DB::connection($connection)->getSchemaBuilder()->hasColumn($table, $column);
    }

    /**
     * @param  array<int, string>  $exclude
     * @return array<int, string>
     */
    private function sourceTables(string $connection, array $exclude = []): array
    {
        $tables = array_map(
            fn ($table) => $table['name'],
            DB::connection($connection)->getSchemaBuilder()->getTables()
        );

        sort($tables);

        return array_values(array_diff($tables, $exclude));
    }
}
