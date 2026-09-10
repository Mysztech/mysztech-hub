<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Quick reachability check for one or more database connections. Prints the
 * resolved host/port/database for each, runs "SELECT 1", and reports the
 * server version and table count on success. Use it before
 * "php artisan db:copy-pgsql-to-pgsql" to confirm both ends connect.
 */
class DbPing extends Command
{
    protected $signature = 'db:ping
                            {connections?* : Connection names to test (default: pgsql and pgsql_source)}
                            {--timeout=10 : Seconds to wait for each connection}';

    protected $description = 'Test that database connections are reachable';

    public function handle(): int
    {
        $names = $this->argument('connections') ?: ['pgsql', 'pgsql_source'];
        $timeout = (int) $this->option('timeout');

        $ok = true;

        foreach ($names as $name) {
            $ok = $this->ping($name, $timeout) && $ok;
            $this->newLine();
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }

    private function ping(string $name, int $timeout): bool
    {
        $this->components->info("Connection [{$name}]");

        $config = config("database.connections.{$name}");

        if ($config === null) {
            $this->components->error("Not defined in config/database.php");

            return false;
        }

        $this->line(sprintf(
            '  driver=%s host=%s port=%s database=%s username=%s',
            $config['driver'] ?? '?',
            $config['host'] ?? ($config['url'] ?? '?'),
            $config['port'] ?? '?',
            $config['database'] ?? '?',
            $config['username'] ?? '?',
        ));

        $started = microtime(true);

        try {
            $connection = DB::connection($name);
            $connection->getPdo()->setAttribute(\PDO::ATTR_TIMEOUT, $timeout);

            $connection->select('SELECT 1');
            $elapsed = round((microtime(true) - $started) * 1000);

            $version = $connection->scalar('SELECT version()');
            $tables = count($connection->getSchemaBuilder()->getTables());

            $this->components->info("Reachable in {$elapsed}ms — {$tables} table(s)");
            $this->line('  '.$version);

            return true;
        } catch (Throwable $e) {
            $elapsed = round((microtime(true) - $started) * 1000);
            $this->components->error("Failed after {$elapsed}ms");
            $this->line('  '.trim(explode("\n", $e->getMessage())[0]));

            return false;
        }
    }
}
