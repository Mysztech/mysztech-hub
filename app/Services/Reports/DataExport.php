<?php

namespace App\Services\Reports;

use AnourValar\EloquentSerialize\Facades\EloquentSerializeFacade;
use App\Enums\ReportStatusEnum;
use App\Enums\ReportTypeEnum;
use App\Jobs\GenerateDataExportReport;
use App\Models\Report;
use App\Models\User;
use Filament\Actions\Exports\Exporter;
use InvalidArgumentException;

/**
 * Starts data exports: the sales reports, receipts, shifts, customers and inventory exports
 * that used to run through Filament's export queue and now produce a stored Report instead.
 * The exporter classes still define the columns; see DataExportWriter for how a file is made.
 */
class DataExport
{
    /**
     * Create the report and queue its generation.
     *
     * @param  class-string<Exporter>  $exporter
     * @param  array<string, string>  $columnMap  column name => header, for the columns the user kept
     * @param  array<string, mixed>  $options
     * @param  string|null  $serializedQuery  the query as it was when the button was clicked; null for
     *                                        exporters that supply their own records (reportRecords)
     */
    public static function request(User $user, string $exporter, array $columnMap, array $options, ?string $serializedQuery, int $totalRows): Report
    {
        $type = ReportTypeEnum::forExporter($exporter)
            ?? throw new InvalidArgumentException("There is no report type for {$exporter}.");

        $report = Report::create([
            'company_id' => $user->staff->company_id,
            'user_id' => $user->getKey(),
            'type' => $type,
            'status' => ReportStatusEnum::Generating,
            'filters' => [
                'exporter' => $exporter,
                'column_map' => $columnMap,
                'options' => $options,
                'total_rows' => $totalRows,
            ],
            'payload' => $serializedQuery,
        ]);

        // The name needs the report's id, so it is set once the row exists.
        $report->update(['filename' => DataExportWriter::baseFileName($report).'.xlsx']);

        GenerateDataExportReport::dispatch($report->getKey());

        return $report;
    }

    /**
     * Run a finished report again with the same columns and the query it was clicked with,
     * so it has the same filters but today's data.
     */
    public static function regenerate(Report $source, User $user): Report
    {
        $filters = $source->filters ?? [];
        $exporter = $filters['exporter'];

        $payload = method_exists($exporter, 'reportRecords') ? null : $source->payload;
        $totalRows = $payload !== null
            ? EloquentSerializeFacade::unserialize(base64_decode($payload))->toBase()->getCountForPagination()
            : $exporter::reportRecords($filters['options'] ?? [])->count();

        return static::request(
            $user,
            $exporter,
            $filters['column_map'] ?? [],
            $filters['options'] ?? [],
            $payload,
            $totalRows,
        );
    }
}
