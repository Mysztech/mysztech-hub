<?php

namespace App\Models;

use App\Enums\ReportStatusEnum;
use App\Enums\ReportTypeEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A generated file (e.g. an items export) that is kept so it can be downloaded again later.
 * Scoped to the company through CompanyScope, see config/model-scopes.php.
 */
class Report extends Model
{
    /**
     * A generating report older than this is treated as dead (the job's own timeout is 30 minutes),
     * so a killed worker can never leave a report stuck as "generating" forever.
     */
    public const STALE_AFTER_MINUTES = 35;

    protected $fillable = [
        'company_id',
        'user_id',
        'type',
        'status',
        'filename',
        'disk',
        'path',
        'csv_path',
        'filters',
        'payload',
        'total_rows',
        'error',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => ReportTypeEnum::class,
            'status' => ReportStatusEnum::class,
            'filters' => 'array',
            'completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Do not leave the file behind in storage once its report is gone.
        static::deleted(function (Report $report): void {
            $report->deleteFile();
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Reports are written to the app's default disk: Laravel Cloud points it at the bucket, and
     * unlike the container's own disk a bucket is shared by the web and queue processes and
     * survives redeploys.
     */
    public static function defaultDisk(): string
    {
        return (string) config('filesystems.default');
    }

    /**
     * Whether a report of this type is still being generated for the user.
     */
    public static function hasActive(int|string $userId, ReportTypeEnum $type): bool
    {
        return static::query()
            ->where('user_id', $userId)
            ->where('type', $type->value)
            ->where('status', ReportStatusEnum::Generating->value)
            ->where('created_at', '>', now()->subMinutes(self::STALE_AFTER_MINUTES))
            ->exists();
    }

    public function isGenerating(): bool
    {
        return $this->status === ReportStatusEnum::Generating
            && $this->created_at?->greaterThan(now()->subMinutes(self::STALE_AFTER_MINUTES)) === true;
    }

    /**
     * The status to show: a report that has been generating for longer than any job can run has failed.
     */
    public function displayStatus(): ReportStatusEnum
    {
        if ($this->status === ReportStatusEnum::Generating && ! $this->isGenerating()) {
            return ReportStatusEnum::Failed;
        }

        return $this->status;
    }

    public function hasFile(): bool
    {
        return $this->status === ReportStatusEnum::Completed && filled($this->disk) && filled($this->path);
    }

    /**
     * Checks the disk itself, which is a request to the bucket in production, so call it once per
     * download rather than for every row of a list.
     */
    public function fileExists(): bool
    {
        return $this->hasFile() && Storage::disk($this->disk)->exists($this->path);
    }

    /**
     * Whether a CSV copy is kept next to the main file (data exports keep both XLSX and CSV).
     */
    public function hasCsv(): bool
    {
        return $this->status === ReportStatusEnum::Completed && filled($this->disk) && filled($this->csv_path);
    }

    public function csvExists(): bool
    {
        return $this->hasCsv() && Storage::disk($this->disk)->exists($this->csv_path);
    }

    /**
     * Delete every file the report stored.
     */
    public function deleteFile(): void
    {
        if (blank($this->disk)) {
            return;
        }

        foreach (array_filter([$this->path, $this->csv_path]) as $path) {
            try {
                Storage::disk($this->disk)->delete($path);
            } catch (\Throwable $exception) {
                // The report is going away regardless; a file that could not be removed is only logged.
                report($exception);
            }
        }
    }
}
