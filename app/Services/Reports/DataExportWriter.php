<?php

namespace App\Services\Reports;

use AnourValar\EloquentSerialize\Facades\EloquentSerializeFacade;
use App\Models\Report;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use League\Csv\Bom;
use League\Csv\Reader as CsvReader;
use League\Csv\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use SplFileObject;
use Throwable;

/**
 * Turns a data export report (a Filament exporter plus the query captured when its button was
 * clicked) into a CSV and an XLSX file.
 *
 * Only the delivery differs from Filament's own export: the exporter still formats every row
 * (columns, number formats, labels), and records are found the way Filament finds them: page
 * through the query's keys, then load each batch with the columns' aggregates and eager loads.
 */
class DataExportWriter
{
    /** Records are loaded and written this many at a time, like Filament's default chunk size. */
    private const CHUNK_SIZE = 100;

    public function __construct(private readonly Report $report) {}

    /**
     * The exporter with the column map and options the report was requested with.
     *
     * A Filament exporter expects an Export record, so an unsaved one stands in for it. It carries
     * the report's id and time, which is all the exporters' file names use.
     */
    public static function makeExporter(Report $report): Exporter
    {
        $filters = $report->filters ?? [];

        return static::makeExport($report)->getExporter($filters['column_map'] ?? [], $filters['options'] ?? []);
    }

    /**
     * The file name (without extension) the report's downloads get.
     */
    public static function baseFileName(Report $report): string
    {
        $export = static::makeExport($report);

        return static::makeExporter($report)->getFileName($export);
    }

    private static function makeExport(Report $report): Export
    {
        $export = new Export;
        $export->exporter = ($report->filters ?? [])['exporter'];
        $export->setAttribute('id', $report->getKey());
        $export->created_at = $report->created_at ?? now();

        return $export;
    }

    /**
     * Write both files to temporary paths, as the report's user (the tenancy scopes read the logged-in
     * user, so the export sees exactly what that user sees). The caller stores them and deletes them.
     *
     * @return array{csv: string, xlsx: string, rows: int, failed: int}
     */
    public function write(): array
    {
        $filters = $this->report->filters ?? [];
        $exporter = static::makeExporter($this->report);
        $columnMap = $filters['column_map'] ?? [];

        $csvPath = tempnam(sys_get_temp_dir(), 'report-csv-');
        $xlsxPath = tempnam(sys_get_temp_dir(), 'report-xlsx-');

        $previousUser = auth()->user();
        auth()->setUser($this->report->user);

        try {
            // The byte order mark lets Excel read the CSV as UTF-8. It is written by hand because the
            // writer only adds one when it renders to a string, not when it writes to a file.
            $csvFile = new SplFileObject($csvPath, 'w+');
            $csvFile->fwrite(Bom::Utf8->value);

            $csv = CsvWriter::from($csvFile);
            $csv->setDelimiter($exporter::getCsvDelimiter());
            $csv->insertOne(array_values($columnMap));

            $rows = 0;
            $failed = 0;

            $writeRecords = function (iterable $records) use ($exporter, $csv, &$rows, &$failed): void {
                foreach ($records as $record) {
                    try {
                        $csv->insertOne($exporter($record));
                        $rows++;
                    } catch (Throwable $exception) {
                        // One bad row must not lose the whole report; it is counted and reported.
                        report($exception);
                        $failed++;
                    }
                }
            };

            $this->eachRecordBatch($exporter, $filters, $writeRecords);

            $this->writeXlsx($exporter, $csvPath, $xlsxPath);
        } catch (Throwable $exception) {
            @unlink($csvPath);
            @unlink($xlsxPath);

            throw $exception;
        } finally {
            $previousUser instanceof Authenticatable ? auth()->setUser($previousUser) : auth()->forgetGuards();
        }

        return ['csv' => $csvPath, 'xlsx' => $xlsxPath, 'rows' => $rows, 'failed' => $failed];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  callable(iterable<Model>): void  $handle
     */
    private function eachRecordBatch(Exporter $exporter, array $filters, callable $handle): void
    {
        $exporterClass = $filters['exporter'];
        $limit = (int) ($filters['total_rows'] ?? 0);

        // Exports of a page that shows computed rows (not a table query) supply their own records.
        if (method_exists($exporterClass, 'reportRecords')) {
            $records = $exporterClass::reportRecords($filters['options'] ?? []);

            // Older query-based reports counted master items, before their exporter supplied grouped rows.
            if ($this->report->payload !== null) {
                $limit = $records->count();
            }

            foreach (($limit > 0 ? $records->take($limit) : $records)->chunk(self::CHUNK_SIZE) as $chunk) {
                $handle($chunk);
            }

            return;
        }

        // Unserialized twice, as Filament does in its two jobs: paging the keys changes the query.
        $payload = base64_decode($this->report->payload);
        $keyQuery = EloquentSerializeFacade::unserialize($payload);
        $loadQuery = EloquentSerializeFacade::unserialize($payload);

        foreach ($exporter->getCachedColumns() as $column) {
            $column->applyRelationshipAggregates($loadQuery);
            $column->applyEagerLoading($loadQuery);
        }

        $remaining = $limit > 0 ? $limit : PHP_INT_MAX;

        $this->eachKeyChunk($keyQuery, function (array $keys) use (&$remaining, $loadQuery, $handle): bool {
            $keys = array_slice($keys, 0, $remaining);

            foreach (array_chunk($keys, self::CHUNK_SIZE) as $batch) {
                /** @var EloquentCollection $records */
                $records = $loadQuery->clone()->find($batch);
                $handle($records);
            }

            $remaining -= count($keys);

            return $remaining > 0;
        });
    }

    /**
     * Page through the primary keys of the query, in the query's own order. This is Filament's
     * PrepareCsvExport::handle(), including its PostgreSQL ordering rules, so an export finds the
     * same records in the same order as before.
     *
     * @param  callable(array<int, mixed>): bool  $handle  return false to stop
     */
    private function eachKeyChunk(Builder $query, callable $handle): void
    {
        $keyName = $query->getModel()->getKeyName();
        $qualifiedKeyName = $query->getModel()->getQualifiedKeyName();

        $databaseConnection = $query->getConnection();
        $databaseGrammar = $query->getGrammar();

        if ($databaseConnection->getDriverName() === 'pgsql') {
            $originalOrders = collect($query->getQuery()->orders)
                ->reject(function (array $order) use ($qualifiedKeyName): bool {
                    if (($order['type'] ?? null) === 'Raw') {
                        return false;
                    }

                    return ($order['column'] ?? null) === $qualifiedKeyName;
                })
                ->unique(function (array $order) use ($databaseGrammar): string {
                    if (($order['type'] ?? null) === 'Raw') {
                        return 'raw:'.($order['sql'] ?? '');
                    }

                    if ($databaseGrammar->isExpression($order['column'] ?? null)) {
                        return 'expression:'.$order['column']->getValue($databaseGrammar);
                    }

                    return 'column:'.($order['column'] ?? '');
                });

            $originalBindings = $query->getRawBindings();

            if (! empty($originalOrders->all())) {
                $firstOrder = $originalOrders->first();

                if (($firstOrder['type'] ?? null) === 'Raw') {
                    $query->reorder();
                    $query->orderByRaw($firstOrder['sql']);
                } else {
                    $query->reorder($firstOrder['column'], $firstOrder['direction']);
                }

                $originalOrders->forget(0);
            } else {
                $query->reorder($qualifiedKeyName);
            }

            foreach ($originalOrders as $order) {
                if (($order['type'] ?? null) === 'Raw') {
                    $query->orderByRaw($order['sql']);
                } elseif (filled($order['column'] ?? null) && filled($order['direction'] ?? null)) {
                    $query->orderBy($order['column'], $order['direction']);
                }
            }

            $newBindings = $query->getRawBindings();

            foreach ($originalBindings as $key => $value) {
                if ($binding = array_diff($value, $newBindings[$key])) {
                    $query->addBinding($binding, $key);
                }
            }
        }

        $baseQuery = $query->toBase();

        if (in_array($query->getQuery()->orders[0]['column'] ?? null, [$keyName, $qualifiedKeyName])) {
            $baseQuery->distinct($qualifiedKeyName);
        }

        /** @phpstan-ignore-next-line */
        $baseQueryOrders = $baseQuery->orders ?? [];
        $baseQueryOrdersCount = count($baseQueryOrders);

        $onKeys = fn (Collection $records): bool => $handle(Arr::pluck($records->all(), $keyName));

        if (
            (
                ($baseQueryOrdersCount === 1) &&
                (! in_array($baseQueryOrders[0]['column'] ?? null, [$keyName, $qualifiedKeyName]))
            ) ||
            ($baseQueryOrdersCount > 1)
        ) {
            $baseQuery->chunk(self::CHUNK_SIZE, $onKeys);

            return;
        }

        $baseQuery
            ->select([$qualifiedKeyName])
            ->orderedChunkById(
                self::CHUNK_SIZE * 10,
                $onKeys,
                column: $qualifiedKeyName,
                alias: $keyName,
                descending: ($baseQueryOrders[0]['direction'] ?? 'asc') === 'desc',
            );
    }

    /**
     * Same as Filament's CreateXlsxFile, reading the CSV that was just written.
     */
    private function writeXlsx(Exporter $exporter, string $csvPath, string $xlsxPath): void
    {
        $writer = app(XlsxWriter::class, ['options' => $exporter->getXlsxWriterOptions()]);
        $writer->openToFile($xlsxPath);

        $exporter->configureXlsxWriterAfterOpen($writer);

        $reader = CsvReader::from($csvPath, 'r');
        $reader->setDelimiter($exporter::getCsvDelimiter());

        $cellStyle = $exporter->getXlsxCellStyle();
        $headerStyle = $exporter->getXlsxHeaderCellStyle() ?? $cellStyle;

        foreach ($reader->getRecords() as $offset => $values) {
            $writer->addRow($offset === 0
                ? $exporter->makeXlsxHeaderRow($values, $headerStyle)
                : $exporter->makeXlsxRow($values, $cellStyle));
        }

        $exporter->configureXlsxWriterBeforeClose($writer);

        $writer->close();
    }
}
