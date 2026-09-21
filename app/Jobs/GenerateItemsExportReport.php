<?php

namespace App\Jobs;

use App\Enums\ReportStatusEnum;
use App\Jobs\Concerns\NotifiesReportUser;
use App\Models\Report;
use App\Services\Reports\ItemsExport;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class GenerateItemsExportReport implements ShouldQueue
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

        // Built in memory, spilling to a temp file past 10 MB, then streamed to the disk in one go.
        $stream = fopen('php://temp/maxmemory:'.(10 * 1024 * 1024), 'w+');

        try {
            $rows = (new ItemsExport($report->company_id, $report->user_id, $report->filters ?? []))->write($stream);

            rewind($stream);

            $disk = Report::defaultDisk();
            $path = "reports/{$report->company_id}/".Str::ulid().'.csv';

            Storage::disk($disk)->put($path, $stream);
        } finally {
            fclose($stream);
        }

        $report->forceFill([
            'status' => ReportStatusEnum::Completed,
            'disk' => $disk,
            'path' => $path,
            'total_rows' => $rows,
            'error' => null,
            'completed_at' => now(),
        ])->save();

        $this->notifyReportUser($report, 'Items export ready', "{$report->filename} ({$rows} rows) can be downloaded from Reports.", true);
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

        $this->notifyReportUser($report, 'Items export failed', 'The export could not be generated. Open Reports to regenerate it.', false);
    }
}
