<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Company Data Cleanup Commands
    |--------------------------------------------------------------------------
    |
    | Artisan commands run, in order, for a company when POST /api/v2/data-cleanup
    | is called (see App\Jobs\CleanupCompanyDataJob). Each entry:
    |
    |   'command'           Artisan command name.
    |   'company_parameter' REQUIRED. Argument/option key the company ID is passed
    |                       as, exactly as Artisan::call() expects it ('company_id'
    |                       for an argument, '--company' for an option). The command
    |                       must restrict itself to that company. The job refuses
    |                       entries without it, because a command that can't take
    |                       the company would run across every company.
    |   'parameters'        Extra arguments/options passed through as-is.
    |
    | Commands that use App\Console\Concerns\ScopesToCompany take '--company'.
    |
    | Not listed: item-representations:clean-orphaned. An orphaned representation
    | has no item, and so no outlet or company, so it can't be cleaned per company.
    |
    */
    'commands' => [
        ['command' => 'sales:cleanup-orphaned-predefined-orders', 'company_parameter' => '--company', 'parameters' => []],
        // --limit=0 lifts the command's default 1000-inventory cap so one run covers the whole company.
        ['command' => 'inventory:recalculate-quantities', 'company_parameter' => '--company', 'parameters' => ['--fix-transactions' => true, '--limit' => 0]],
        ['command' => 'print-receipt-cache:cleanup-closed-shifts', 'company_parameter' => '--company', 'parameters' => []],
        ['command' => 'sales:cleanup-duplicates', 'company_parameter' => '--company', 'parameters' => []],
        ['command' => 'sales:cleanup-table-data', 'company_parameter' => '--company', 'parameters' => []],
    ],

    /*
    | Seconds a company's cleanup is treated as running. A second request for the
    | same company inside this window is dropped rather than queued twice.
    */
    'unique_for' => 1800,

    /*
    | Hours a non-custom open order must stay marked occupied, with no sale linked
    | to it, before sales:cleanup-orphaned-predefined-orders sets it back to
    | unoccupied. The grace period keeps a sale that is still syncing from a
    | device from being mistaken for a stale flag.
    */
    'stale_occupied_after_hours' => 24,
];
