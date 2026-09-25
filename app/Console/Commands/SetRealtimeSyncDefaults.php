<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Sets each company's realtime_sync_enabled default from its device count,
 * right after a MySQL -> PostgreSQL data load.
 *
 * The column does not exist on the MySQL source, so every row lands on the
 * migration's default (true) once db:copy-mysql-to-pgsql finishes. This
 * command replaces that blanket default with a per-company one: a company
 * with only one POS device has nothing to synchronise in real time between
 * devices, so it starts disabled; a company with more than one starts
 * enabled. A superadmin can still flip it by hand afterwards from the
 * company's edit page — this only decides the starting value.
 *
 * Meant to run once, after db:copy-mysql-to-pgsql / db:verify-migration and
 * before the app goes live on the target. Safe to re-run before go-live (it
 * always recomputes from the current device counts), but running it again
 * afterwards will overwrite any manual toggle a superadmin has since set.
 */
class SetRealtimeSyncDefaults extends Command
{
    protected $signature = 'db:set-realtime-sync-defaults
                            {--connection=pgsql : Connection to operate on}
                            {--dry-run : Show what would change without writing}';

    protected $description = "Default each company's realtime sync toggle from its POS device count (1 device = off, >1 = on)";

    public function handle(): int
    {
        $connection = $this->option('connection');
        $dryRun = $this->option('dry-run');

        $rows = DB::connection($connection)
            ->table('companies')
            ->leftJoin('outlets', 'outlets.company_id', '=', 'companies.id')
            ->leftJoin('pos_devices', 'pos_devices.outlet_id', '=', 'outlets.id')
            ->selectRaw('companies.id as company_id, companies.name as company_name, companies.realtime_sync_enabled as current_value, count(pos_devices.id) as device_count')
            ->groupBy('companies.id', 'companies.name', 'companies.realtime_sync_enabled')
            ->orderBy('companies.name')
            ->get();

        $this->components->info(($dryRun ? '[dry run] ' : '').'Realtime sync defaults — '.count($rows).' company(ies)');

        $changes = [];

        foreach ($rows as $row) {
            $shouldEnable = $row->device_count > 1;
            $currentlyEnabled = (bool) $row->current_value;

            if ($shouldEnable === $currentlyEnabled) {
                continue;
            }

            $changes[] = [
                $row->company_name,
                $row->device_count,
                $currentlyEnabled ? 'on' : 'off',
                $shouldEnable ? 'on' : 'off',
            ];

            if (! $dryRun) {
                DB::connection($connection)
                    ->table('companies')
                    ->where('id', $row->company_id)
                    ->update(['realtime_sync_enabled' => $shouldEnable]);
            }
        }

        if ($changes === []) {
            $this->line('  No changes — every company already matches its device count.');

            return self::SUCCESS;
        }

        $this->table(['Company', 'Devices', 'Was', 'Now'], $changes);

        $this->info(($dryRun ? 'Would change ' : 'Changed ').count($changes).' of '.count($rows).' company(ies).');

        return self::SUCCESS;
    }
}
