<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Throwable;

/**
 * Readiness check to run before a PostgreSQL cutover.
 *
 * Every check here corresponds to something that has actually gone wrong, or
 * that would fail silently in production. It is read-only and safe to run at
 * any time — run it early and often, not just on cutover night.
 *
 * Exit code is non-zero if any blocking check fails, so it can gate a script.
 */
class MigrationPreflight extends Command
{
    protected $signature = 'db:preflight
                            {--source=mysql : MySQL source connection}
                            {--target=pgsql : PostgreSQL target connection}
                            {--post-load : Also run the checks that only make sense once data is loaded}';

    protected $description = 'Verify the application, schema and connections are ready for a PostgreSQL cutover';

    /**
     * SQL that MySQL accepts and PostgreSQL does not. Each would throw at
     * runtime on the reporting pages.
     *
     * DATE(...) is deliberately absent: it is valid, identical syntax on
     * both engines (confirmed during this migration — SalesSummaryExporter.php,
     * SalesSummaryChart.php and SalesSummaryStatsOverview.php all keep it
     * unchanged, fixing only the alias-based GROUP BY around it). Including
     * it here would flag those three files forever with no way to "fix"
     * the finding, since there is nothing to change.
     */
    private const MYSQL_ONLY_SQL = [
        'HOUR(', 'MONTH(', 'YEAR(', 'TIME(',
        'JSON_EXTRACT', 'JSON_UNQUOTE', 'JSON_LENGTH',
        'GROUP_CONCAT', 'IFNULL(', 'DATE_FORMAT', 'STR_TO_DATE',
        'SHOW TABLES', 'FOREIGN_KEY_CHECKS', 'RAND()', 'FIND_IN_SET',
    ];

    private int $failures = 0;

    private int $warnings = 0;

    public function handle(): int
    {
        $this->info('PostgreSQL cutover preflight — read-only.');
        $this->newLine();

        $this->checkConnections();
        $this->checkApplicationCode();
        $this->checkTestConfiguration();
        $this->checkSchema();
        $this->checkLoadTooling();

        if ($this->option('post-load')) {
            $this->checkSequences();
            $this->checkConstraints();
        }

        $this->newLine();

        if ($this->failures > 0) {
            $this->error("NOT READY — {$this->failures} blocking issue(s), {$this->warnings} warning(s).");

            return self::FAILURE;
        }

        if ($this->warnings > 0) {
            $this->warn("Ready, with {$this->warnings} warning(s) to review.");

            return self::SUCCESS;
        }

        $this->info('All checks passed.');

        return self::SUCCESS;
    }

    private function checkConnections(): void
    {
        $this->components->info('Connections');

        $target = $this->option('target');
        $source = $this->option('source');

        $this->assert(
            'Default connection is the PostgreSQL target',
            config('database.default') === $target,
            'config("database.default") is ['.config('database.default').'], expected ['.$target.']'
        );

        try {
            DB::connection($target)->getPdo();
            $driver = DB::connection($target)->getDriverName();

            $this->assert(
                "Connection [{$target}] reachable ({$driver})",
                $driver === 'pgsql',
                "expected driver [pgsql], got [{$driver}]"
            );
        } catch (Throwable $e) {
            $this->assert("Connection [{$target}] reachable", false, $e->getMessage());
        }

        // Once MySQL is decommissioned the source connection is gone for good,
        // yet the 'mysql' connection still "resolves" against its hard-coded
        // 127.0.0.1:3306/laravel fallbacks and throws Connection refused. That
        // is not a cutover blocker post-migration — report it and skip the
        // remaining source-dependent checks rather than failing the run.
        if (! $this->sourceConfigured()) {
            $this->warnCheck("Connection [{$source}] not configured — MySQL source checks skipped", false);
            $this->line('      No DB_MYSQL_* set. Expected after decommissioning; only the pre-cutover data copy needs the source.');

            return;
        }

        try {
            DB::connection($source)->getPdo();
            $driver = DB::connection($source)->getDriverName();

            $this->assert(
                "Connection [{$source}] reachable ({$driver})",
                $driver === 'mysql',
                "expected driver [mysql], got [{$driver}]"
            );
        } catch (Throwable $e) {
            $this->assert("Connection [{$source}] reachable", false, $e->getMessage());
        }
    }

    /**
     * Whether a real MySQL source is available to compare against. The 'mysql'
     * connection always has fallback values, so a truthy config proves nothing;
     * the source is only genuinely configured if its env vars were actually set.
     */
    private function sourceConfigured(): bool
    {
        if ($this->option('source') !== 'mysql') {
            return true;
        }

        return env('DB_MYSQL_URL') !== null || env('DB_MYSQL_HOST') !== null;
    }

    /**
     * The Phase 3 gate. These are silent or loud runtime failures, not load
     * failures — no data check will catch them.
     */
    private function checkApplicationCode(): void
    {
        $this->components->info('Application code');

        $mysqlOnly = [];
        $likeSites = 0;
        $scanned = 0;

        // app/ is large enough (500+ files) that this scan takes a
        // perceptible moment with zero feedback otherwise.
        foreach ($this->phpFiles(app_path()) as $file) {
            $scanned++;

            if ($scanned % 100 === 0) {
                $this->line("    scanned {$scanned} file(s)...");
            }

            // Comments stripped first: an explanatory comment mentioning e.g.
            // "GROUP_CONCAT" (exactly the kind this codebase now has, left
            // behind by the fix itself) would otherwise match as if it were
            // still live SQL.
            $contents = $this->stripComments(file_get_contents($file));
            $relative = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file);

            foreach (self::MYSQL_ONLY_SQL as $needle) {
                // Only flag inside raw SQL helpers, and only within the same
                // statement — [^;]*? stops at the next semicolon so a match
                // can't span into an unrelated later call anywhere else in
                // the file (the previous .*/s pattern had no such boundary).
                if (preg_match('/(selectRaw|whereRaw|orderByRaw|groupByRaw|havingRaw|DB::raw|DB::statement|DB::select|DB::unprepared)\s*\([^;]*?'.preg_quote($needle, '/').'/is', $contents)) {
                    $mysqlOnly[$relative][] = rtrim($needle, '(');
                }
            }

            $likeSites += preg_match_all("/['\"]like['\"]/i", $contents);
        }

        $this->line("    scanned {$scanned} file(s) total.");

        $this->assert(
            'No MySQL-only SQL remains in app/',
            $mysqlOnly === [],
            count($mysqlOnly).' file(s) still contain MySQL-only SQL — reports will throw on PostgreSQL'
        );

        foreach ($mysqlOnly as $file => $needles) {
            $this->line('      '.$file.' → '.implode(', ', array_unique($needles)));
        }

        // LIKE is not an error on PostgreSQL, it is a silent behaviour change:
        // searches stop matching on case. Cannot be auto-detected reliably,
        // so it is always surfaced for manual confirmation.
        $this->warnCheck(
            "LIKE operators found ({$likeSites}) — confirm each is ILIKE or intentionally case-exact",
            $likeSites === 0
        );
    }

    private function checkTestConfiguration(): void
    {
        $this->components->info('Tests');

        $envTesting = base_path('.env.testing');
        $usesSqlite = file_exists($envTesting)
            && str_contains(file_get_contents($envTesting), 'DB_CONNECTION=sqlite');

        $this->warnCheck(
            'Test suite runs against PostgreSQL, not SQLite',
            ! $usesSqlite,
        );

        if ($usesSqlite) {
            $this->line('      SQLite cannot validate PostgreSQL-specific SQL; the rewrites are untested.');
        }
    }

    private function checkSchema(): void
    {
        $this->components->info('Schema');

        $target = $this->option('target');

        // An empty target — no "migrations" table at all — is the normal,
        // expected state before "php artisan migrate --force" has run (e.g.
        // staging runbook step 2, run deliberately before step 3). Distinguish
        // that from a genuine problem rather than reporting either as the
        // same raw exception.
        $migrated = DB::connection($target)->getSchemaBuilder()->hasTable('migrations');

        if (! $migrated) {
            $this->warnCheck('Schema not built yet', false);
            $this->line('      No "migrations" table on ['.$target.'] — run "php artisan migrate --force" first. Expected at this point in the runbook, not a failure.');

            return;
        }

        try {
            // Migrator::setConnection() returns void, so it cannot be chained.
            $migrator = app('migrator');
            $migrator->setConnection($target);

            $onDisk = array_keys($migrator->getMigrationFiles(database_path('migrations')));
            $ran = $migrator->getRepository()->getRan();
            $pending = array_diff($onDisk, $ran);

            // $ran can exceed $onDisk when older migrations were later removed
            // from disk (renamed/squashed) — their table rows remain and are
            // not a problem. Only a file on disk with no matching row is.
            $this->assert(
                'No pending migrations ('.count($onDisk).' on disk, '.count($pending).' pending)',
                $pending === [],
                count($pending).' migration(s) on disk have not run: '.implode(', ', $pending)
            );
        } catch (Throwable $e) {
            $this->warnCheck('Migration status readable', false);
            $this->line('      '.$e->getMessage());
        }

        if (! $this->sourceConfigured()) {
            return;
        }

        try {
            $sourceTables = count(DB::connection($this->option('source'))->getSchemaBuilder()->getTables());
            $targetTables = count(DB::connection($target)->getSchemaBuilder()->getTables());

            $this->assert(
                "Table counts match (source {$sourceTables}, target {$targetTables})",
                $sourceTables === $targetTables,
                'schema differs between source and target — did migrate run against the right connection?'
            );
        } catch (Throwable $e) {
            $this->warnCheck('Table counts comparable', false);
            $this->line('      '.$e->getMessage());
        }
    }

    /**
     * The two things that stop a load dead on cutover night.
     */
    private function checkLoadTooling(): void
    {
        $this->components->info('Load tooling');

        // pgloader's driver cannot negotiate caching_sha2_password. Enabling
        // the native plugin needs a server restart, so this must be known well
        // before the maintenance window. Only relevant while a MySQL source is
        // still attached — skip it entirely once decommissioned.
        if ($this->sourceConfigured()) {
            try {
                $plugin = DB::connection($this->option('source'))
                    ->selectOne("SELECT plugin FROM mysql.user WHERE user = 'pgloader' LIMIT 1");

                if ($plugin === null) {
                    $this->warnCheck("MySQL 'pgloader' user exists", false);
                    $this->line('      Create it before the window: IDENTIFIED WITH mysql_native_password');
                } else {
                    $this->assert(
                        "MySQL 'pgloader' user uses mysql_native_password",
                        $plugin->plugin === 'mysql_native_password',
                        "uses [{$plugin->plugin}]; pgloader cannot authenticate — needs a server restart to change"
                    );
                }
            } catch (Throwable $e) {
                $this->warnCheck('MySQL auth plugin readable (needs privileges on mysql.user)', false);
            }
        }

        $this->warnCheck(
            'pgloader load definition present',
            file_exists(base_path('docker/pgloader/mts_pos.load'))
        );
    }

    /**
     * Sequence desync is the most common post-migration production failure:
     * the load succeeds, then the first insert throws a duplicate key.
     */
    private function checkSequences(): void
    {
        $this->components->info('Sequences');

        $rows = DB::connection($this->option('target'))->select("
            SELECT tab.relname AS table_name, col.attname AS column_name, seq.relname AS sequence_name
            FROM pg_class seq
            JOIN pg_depend d ON d.objid = seq.oid AND d.deptype = 'a'
            JOIN pg_class tab ON tab.oid = d.refobjid
            JOIN pg_attribute col ON col.attrelid = tab.oid AND col.attnum = d.refobjsubid
            WHERE seq.relkind = 'S'
        ");

        $desynced = [];

        foreach ($rows as $row) {
            $state = DB::connection($this->option('target'))->selectOne(sprintf(
                'SELECT (SELECT COALESCE(MAX(%s), 0) FROM %s)::bigint AS max_id,
                        (SELECT last_value FROM %s)::bigint AS last_value,
                        (SELECT is_called FROM %s) AS is_called',
                $this->quote($row->column_name),
                $this->quote($row->table_name),
                $this->quote($row->sequence_name),
                $this->quote($row->sequence_name)
            ));

            $next = $state->is_called ? $state->last_value + 1 : $state->last_value;

            if ($state->max_id >= $next) {
                $desynced[] = $row->table_name.' (max '.$state->max_id.', next '.$next.')';
            }
        }

        $this->assert(
            count($rows).' sequence(s) in sync with their table',
            $desynced === [],
            count($desynced).' sequence(s) will throw duplicate key on first insert'
        );

        foreach ($desynced as $entry) {
            $this->line('      '.$entry);
        }
    }

    private function checkConstraints(): void
    {
        $this->components->info('Constraints');

        $rows = DB::connection($this->option('target'))->select("
            SELECT con.convalidated AS validated
            FROM pg_constraint con
            JOIN pg_class rel ON rel.oid = con.conrelid
            JOIN pg_namespace nsp ON nsp.oid = rel.relnamespace
            WHERE con.contype = 'f' AND nsp.nspname = 'public'
        ");

        $notValid = count(array_filter($rows, fn ($row) => ! $row->validated));

        $this->assert(
            count($rows).' foreign key(s) present',
            count($rows) > 0,
            'no foreign keys found — did db:pg-constraints restore run?'
        );

        // NOT VALID is expected and by design: existing orphans are preserved
        // while new writes are enforced. Reported so the count can be compared
        // against the rehearsal.
        $this->line('      '.$notValid.' NOT VALID (expected — existing orphans kept, new writes enforced)');
    }

    private function assert(string $label, bool $passed, string $detail = ''): void
    {
        if ($passed) {
            $this->line('  <fg=green>PASS</> '.$label);

            return;
        }

        $this->failures++;
        $this->line('  <fg=red>FAIL</> '.$label);

        if ($detail !== '') {
            $this->line('      '.$detail);
        }
    }

    private function warnCheck(string $label, bool $passed): void
    {
        if ($passed) {
            $this->line('  <fg=green>PASS</> '.$label);

            return;
        }

        $this->warnings++;
        $this->line('  <fg=yellow>WARN</> '.$label);
    }

    /**
     * Removes PHP comments (// # /* *​/ and docblocks) via the real tokenizer
     * rather than a regex, so a string or heredoc that happens to contain
     * "//" or "/*" can't be mistaken for one. Whitespace is substituted in
     * place of each stripped token so line numbers and surrounding spacing
     * are preserved, which keeps this safe to reuse for other checks later.
     */
    private function stripComments(string $source): string
    {
        $stripped = '';

        foreach (token_get_all($source) as $token) {
            if (is_array($token)) {
                [$id, $text] = $token;

                if (in_array($id, [T_COMMENT, T_DOC_COMMENT], true)) {
                    $stripped .= str_repeat(' ', strlen($text));

                    continue;
                }

                $stripped .= $text;
            } else {
                $stripped .= $token;
            }
        }

        return $stripped;
    }

    /**
     * @return iterable<string>
     */
    private function phpFiles(string $directory): iterable
    {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));

        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                yield $file->getPathname();
            }
        }
    }

    private function quote(string $identifier): string
    {
        return '"'.str_replace('"', '""', $identifier).'"';
    }
}
