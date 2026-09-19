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

    public function __construct(protected string $companyId) {}

    public function uniqueId(): string
    {
        return $this->companyId;
    }

    public function uniqueFor(): int
    {
        return (int) config('data-cleanup.unique_for', 1800);
    }

    public function handle(): void
    {
        $commands = config('data-cleanup.commands', []);

        if ($commands === []) {
            Log::info('Company data cleanup requested but no commands are configured', [
                'company_id' => $this->companyId,
            ]);

            return;
        }

        foreach ($commands as $entry) {
            $this->runCommand($entry);
        }
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Company data cleanup failed', [
            'company_id' => $this->companyId,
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

        // One failing command must not stop the rest of the company's cleanup.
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
