<?php

namespace App\Jobs;

use App\Enums\ReportStatusEnum;
use App\Jobs\Concerns\NotifiesReportUser;
use App\Models\Report;
use App\Services\Reports\DataExportWriter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class GenerateDataExportReport implements ShouldQueue
{
    use NotifiesReportUser;
    use Queueable;

    /** A failed export is not retried; the user can regenerate it from the reports page. */
    public int $tries = 1;

    public int $timeout = 1800;

    public bool $failOnTimeout = true;

    public function __construct(public readonly int $reportId) {}

    public function handle(): void
    {
        // No logged-in user here, so the company scope does not apply; the report is found by id only.
        $report = Report::withoutGlobalScopes()->find($this->reportId);

        if (! $report) {
            return;
        }

        $files = (new DataExportWriter($report))->write();

        try {
            $disk = Report::defaultDisk();
            $directory = "reports/{$report->company_id}/".Str::ulid();

            Storage::disk($disk)->put("{$directory}.xlsx", fopen($files['xlsx'], 'r'));
            Storage::disk($disk)->put("{$directory}.csv", fopen($files['csv'], 'r'));
        } finally {
            @unlink($files['xlsx']);
            @unlink($files['csv']);
        }

        $failed = $files['failed'];

        $report->forceFill([
            'status' => ReportStatusEnum::Completed,
            'disk' => $disk,
            'path' => "{$directory}.xlsx",
            'csv_path' => "{$directory}.csv",
            'total_rows' => $files['rows'],
            'error' => $failed > 0 ? "{$failed} row(s) could not be exported and are missing from the file." : null,
            'completed_at' => now(),
        ])->save();

        $label = $report->type->label();
        $body = "{$label} ({$files['rows']} rows) can be downloaded from Reports.".($failed > 0 ? " {$failed} row(s) could not be exported." : '');

        $this->notifyReportUser($report, "{$label} export ready", $body, $failed === 0);
    }

    public function failed(Throwable $exception): void
    {
        $report = Report::withoutGlobalScopes()->find($this->reportId);

        if (! $report) {
            return;
        }

        $report->forceFill([
            'status' => ReportStatusEnum::Failed,
            'error' => Str::limit($exception->getMessage(), 500),
        ])->save();

        $this->notifyReportUser($report, "{$report->type->label()} export failed", 'The export could not be generated. Open Reports to regenerate it.', false);
    }
}
