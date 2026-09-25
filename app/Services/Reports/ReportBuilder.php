<?php

namespace App\Services\Reports;

use AnourValar\EloquentSerialize\Facades\EloquentSerializeFacade;
use App\Enums\ReportTypeEnum;
use App\Models\Report;
use App\Models\User;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;

/**
 * Creates a report from the Create New Report form. The buttons on the pages capture the page's own
 * table query; here there is no page, so each report's query is built from the filters chosen in the form.
 */
class ReportBuilder
{
    /** The same ceiling the export buttons on the pages use. */
    public const MAX_ROWS = 100000;

    /**
     * The report types this user may create, in the order they are listed.
     *
     * @return array<int, ReportTypeEnum>
     */
    public static function availableTypes(User $user): array
    {
        return array_values(array_filter(
            ReportTypeEnum::cases(),
            fn (ReportTypeEnum $type): bool => $user->can($type->permission()),
        ));
    }

    /**
     * @param  array<string, mixed>  $filters  the values of the chosen report's own filters
     *
     * @throws ReportRequestException
     */
    public static function create(ReportTypeEnum $type, User $user, array $filters): Report
    {
        if (! $user->can($type->permission())) {
            throw new ReportRequestException('You do not have permission to create this report.');
        }

        if (! $type->isDataExport()) {
            if (Report::hasActive($user->getKey(), $type)) {
                throw new ReportRequestException('An items export is already being generated. Please wait until it finishes.');
            }

            return ItemsExport::request($user, $filters);
        }

        $exporter = $type->exporter();
        $options = ['filterData' => $filters];

        // A page that shows computed rows gives its exporter the records; every other one is a query.
        if (method_exists($exporter, 'reportRecords')) {
            $query = null;
            $totalRows = $exporter::reportRecords($options)->count();
        } else {
            $query = $exporter::queryForFilters($exporter::getModel()::query(), $filters);
            $totalRows = $query->toBase()->getCountForPagination();
        }

        if ($totalRows === 0) {
            throw new ReportRequestException('Nothing matches these filters, so there is nothing to report. Try a wider period or fewer filters.');
        }

        if ($totalRows > self::MAX_ROWS) {
            throw new ReportRequestException(number_format($totalRows).' rows match, which is more than the '.number_format(self::MAX_ROWS).' a report can hold. Please narrow the period or filters.');
        }

        return DataExport::request(
            $user,
            $exporter,
            static::columnMap($exporter),
            $options,
            // base64-encoded: the raw serialize() output isn't valid UTF-8, and MySQL silently
            // truncates it when written to a utf8mb4 text column instead of erroring.
            $query ? base64_encode(EloquentSerializeFacade::serialize($query)) : null,
            $totalRows,
        );
    }

    /**
     * Every column the exporter offers that is switched on by default, with its normal header.
     *
     * @param  class-string<Exporter>  $exporter
     * @return array<string, string>
     */
    private static function columnMap(string $exporter): array
    {
        return collect($exporter::getVisibleColumns())
            ->filter(fn (ExportColumn $column): bool => $column->isEnabledByDefault())
            ->mapWithKeys(fn (ExportColumn $column): array => [$column->getName() => $column->getLabel()])
            ->all();
    }
}
