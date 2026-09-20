<?php

namespace App\Console\Commands;

use App\Jobs\CleanupCompanyDataJob;
use App\Models\Company;
use Illuminate\Console\Command;

class RunDataCleanupForAllCompanies extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'data-cleanup:run-all
                            {--company= : Only run for this company ID}
                            {--sync : Run each company inline instead of queueing it}
                            {--force : Skip the confirmation prompt}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run the corrupted-data cleanup (config/data-cleanup.php) for every company, like POST /api/v2/data-cleanup does for one';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // Global scopes are skipped so the list can't be shrunk by an authenticated caller's scope.
        $companies = Company::query()->withoutGlobalScopes();

        if ($this->option('company')) {
            $companies->whereKey($this->option('company'));
        }

        $companyIds = $companies->orderBy('id')->pluck('id');

        if ($companyIds->isEmpty()) {
            $this->info('No companies found.');

            return self::SUCCESS;
        }

        $commands = collect(config('data-cleanup.commands', []))->pluck('command');
        $mode = $this->option('sync') ? 'run inline' : 'queued';

        $this->line("Commands per company: {$commands->implode(', ')}");

        if (! $this->option('force') && ! $this->confirm("Clean up {$companyIds->count()} company(ies) ({$mode})? This deletes data.")) {
            $this->warn('Aborted.');

            return self::FAILURE;
        }

        foreach ($companyIds as $companyId) {
            if ($this->option('sync')) {
                foreach (CleanupCompanyDataJob::forCompany((string) $companyId) as $job) {
                    dispatch_sync($job);
                }
            } else {
                CleanupCompanyDataJob::dispatchForCompany((string) $companyId);
            }

            $this->line("  {$companyId}");
        }

        $jobCount = $companyIds->count() * $commands->count();

        $this->info($this->option('sync')
            ? "Cleaned up {$companyIds->count()} company(ies)."
            : "Queued {$jobCount} job(s): one per command for {$companyIds->count()} company(ies). Results are in the log.");

        return self::SUCCESS;
    }
}
