<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Throwable;

class CleanupCompanyDataJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue;

    public int $timeout = 1800;

    // Cleanups mutate data; never retry a run that may have half-finished.
    public int $tries = 1;

    public function __construct(protected string $companyId, protected string $command) {}

    /**
     * Queue one job per configured command for the company, in config order.
     * Each command runs (and can fail or be retried) on its own, instead of all
     * of them sharing one job's timeout and one job's fate.
     *
     * @return int the number of jobs queued
     */
    public static function dispatchForCompany(string $companyId): int
    {
        $jobs = self::forCompany($companyId);

        if ($jobs === []) {
            Log::info('Company data cleanup requested but no commands are configured', [
                'company_id' => $companyId,
            ]);
        }

        foreach ($jobs as $job) {
            dispatch($job);
        }

        return count($jobs);
    }

    /**
     * One job per configured command for the company, in config order.
     *
     * @return array<int, self>
     */
    public static function forCompany(string $companyId): array
    {
        return collect(config('data-cleanup.commands', []))
            ->map(fn (array $entry): self => new self($companyId, $entry['command']))
            ->values()
            ->all();
    }

    public function uniqueId(): string
    {
        return $this->companyId.'|'.$this->command;
    }

    public function uniqueFor(): int
    {
        return (int) config('data-cleanup.unique_for', 1800);
    }

    public function handle(): void
    {
        $entry = collect(config('data-cleanup.commands', []))->firstWhere('command', $this->command);

        if ($entry === null) {
            Log::warning('Company data cleanup command is no longer configured, skipping', [
                'company_id' => $this->companyId,
                'command' => $this->command,
            ]);

            return;
        }

        $this->runCommand($entry);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Company data cleanup failed', [
            'company_id' => $this->companyId,
            'command' => $this->command,
            'error' => $exception->getMessage(),
        ]);

        report($exception);
    }

    /**
     * @param  array{command: string, company_parameter?: string|null, parameters?: array<string, mixed>}  $entry
     */
    protected function runCommand(array $entry): void
    {
        $command = $entry['command'];

        // The company is passed to the command explicitly and no user is authenticated, so
        // the whole company is cleaned regardless of who triggered it. A command that can't
        // take the company would run across every company, so it is refused, not run.
        if (empty($entry['company_parameter'])) {
            Log::error('Company data cleanup command skipped: it does not declare a company parameter', [
                'company_id' => $this->companyId,
                'command' => $command,
            ]);

            return;
        }

        $parameters = $entry['parameters'] ?? [];
        $parameters[$entry['company_parameter']] = $this->companyId;

        // A command that throws is logged and reported instead of failing the job.
        try {
            $exitCode = Artisan::call($command, $parameters);

            Log::log($exitCode === 0 ? 'info' : 'error', 'Company data cleanup command finished', [
                'company_id' => $this->companyId,
                'command' => $command,
                'exit_code' => $exitCode,
                'output' => trim(Artisan::output()),
            ]);
        } catch (Throwable $e) {
            Log::error('Company data cleanup command threw', [
                'company_id' => $this->companyId,
                'command' => $command,
                'error' => $e->getMessage(),
            ]);

            report($e);
        }
    }
}
