<?php

/**
 * Throwaway: list columns that exist on the MySQL source but are missing from
 * the freshly-migrated PostgreSQL schema (the drift that breaks
 * db:copy-mysql-to-pgsql), and vice versa.
 *
 * Run AFTER `php artisan migrate:fresh --force`:
 *   php artisan tinker storage/column_diff.php
 *
 * Delete this file afterwards.
 */

use Illuminate\Support\Facades\DB;

$src = 'mysql';
$tgt = 'pgsql';

$srcTables = collect(DB::connection($src)->getSchemaBuilder()->getTableListing())
    ->map(fn ($t) => str_contains($t, '.') ? explode('.', $t)[1] : $t);

$clean = true;

foreach ($srcTables as $table) {
    try {
        $srcCols = collect(DB::connection($src)->getSchemaBuilder()->getColumnListing($table));
        $tgtCols = collect(DB::connection($tgt)->getSchemaBuilder()->getColumnListing($table));

        if ($tgtCols->isEmpty()) {
            echo "  {$table}: MISSING TABLE on pgsql\n";
            $clean = false;

            continue;
        }

        $missingInPg = $srcCols->diff($tgtCols)->values();
        $extraInPg = $tgtCols->diff($srcCols)->values();

        if ($missingInPg->isNotEmpty() || $extraInPg->isNotEmpty()) {
            $clean = false;
            echo "  {$table}:\n";
            if ($missingInPg->isNotEmpty()) {
                echo "      on mysql, not pgsql (copy SKIPS these — a real column belongs in a migration): ".$missingInPg->implode(', ')."\n";
            }
            if ($extraInPg->isNotEmpty()) {
                echo "      on pgsql, not mysql (harmless): ".$extraInPg->implode(', ')."\n";
            }
        }
    } catch (\Throwable $e) {
        $clean = false;
        echo "  {$table}: ".$e->getMessage()."\n";
    }
}

echo $clean
    ? "\nNo column drift.\n"
    : "\nReview each 'on mysql, not pgsql' column: if it holds real data, add a migration; if it's a surrogate the schema dropped on purpose, the copy will skip it (with a warning).\n";
