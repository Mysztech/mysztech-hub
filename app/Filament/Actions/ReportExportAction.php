<?php

namespace App\Filament\Actions;

use AnourValar\EloquentSerialize\Facades\EloquentSerializeFacade;
use App\Filament\Customer\Resources\Reports\ReportResource;
use App\Services\Reports\DataExport;
use Filament\Actions\Action;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Notifications\Notification;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Support\Arr;
use Illuminate\Support\Number;
use Livewire\Component;

/**
 * Filament's ExportAction, with the same modal (column picker, options, row limit), but instead of
 * queueing Filament's own export it stores the export as a Report: generated in the background as
 * the logged-in user, kept on the reports page, and downloadable again later as XLSX or CSV.
 *
 * The query is captured here, at click time, exactly as Filament captures it (the table's current
 * filters and search, then the exporter's modifyQuery()); a queue worker has no session to rebuild it from.
 */
class ReportExportAction extends ExportAction
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->modalDescription('The export is generated in the background and kept under Reports, where you can download it again as XLSX or CSV.');

        $this->action(function (ReportExportAction $action, array $data, Component $livewire): void {
            $exporter = $action->getExporter();

            // Exports of a page that shows computed rows have no table query; the exporter supplies the records.
            $ownsRecords = method_exists($exporter, 'reportRecords');

            $query = null;

            if (! $ownsRecords) {
                $query = $livewire instanceof HasTable
                    ? $livewire->getTableQueryForExport()
                    : $exporter::getModel()::query();

                $query = $exporter::modifyQuery($query);
            }

            $options = array_merge($action->getOptions(), Arr::except($data, ['columnMap']));

            if ($query && $this->modifyQueryUsing) {
                $query = $this->evaluate($this->modifyQueryUsing, ['query' => $query, 'options' => $options]) ?? $query;
            }

            $totalRows = $ownsRecords
                ? $exporter::reportRecords($options)->count()
                : $query->toBase()->getCountForPagination();

            if ($query && $query->getQuery()->limit) {
                $totalRows = min($totalRows, $query->getQuery()->limit);
            }

            $maxRows = $action->getMaxRows() ?? $totalRows;

            if ($maxRows < $totalRows) {
                $action->failureNotification(
                    Notification::make()
                        ->title(__('filament-actions::export.notifications.max_rows.title'))
                        ->body(trans_choice('filament-actions::export.notifications.max_rows.body', $maxRows, [
                            'count' => Number::format($maxRows),
                        ]))
                        ->danger(),
                );

                $action->failure();

                return;
            }

            $columnMap = $this->columnMapFrom($action, $exporter, $data);

            if (empty($columnMap)) {
                Notification::make()
                    ->title(__('filament-actions::export.notifications.no_columns.title'))
                    ->body(__('filament-actions::export.notifications.no_columns.body'))
                    ->danger()
                    ->send();

                $action->halt();

                return;
            }

            DataExport::request(
                auth($action->getAuthGuard())->user(),
                $exporter,
                $columnMap,
                $options,
                $query ? EloquentSerializeFacade::serialize($query) : null,
                $totalRows,
            );

            $action->successNotification(
                Notification::make()
                    ->title('Export started')
                    ->body('It is being generated and will be ready under Reports shortly.')
                    ->success()
                    ->actions([
                        Action::make('view')
                            ->label('Open Reports')
                            ->url(ReportResource::getUrl('index'))
                            ->markAsRead(),
                    ]),
            );
        });
    }

    /**
     * The columns the user kept in the modal, with the headers they gave them, as Filament builds it.
     *
     * @param  class-string<Exporter>  $exporter
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    private function columnMapFrom(ReportExportAction $action, string $exporter, array $data): array
    {
        if ($action->hasColumnMapping()) {
            return collect($exporter::getVisibleColumns())
                ->filter(fn (ExportColumn $column): bool => (bool) data_get($data['columnMap'], "{$column->getName()}.isEnabled", false))
                ->mapWithKeys(fn (ExportColumn $column): array => [
                    $column->getName() => data_get($data['columnMap'], "{$column->getName()}.label", $column->getLabel()),
                ])
                ->all();
        }

        $visibleTableColumnNames = $action->isEnablingVisibleTableColumnsByDefault() ? $action->getVisibleTableColumnNames() : [];

        return collect($exporter::getVisibleColumns())
            ->when(
                $action->isEnablingVisibleTableColumnsByDefault(),
                fn ($columns) => $columns->filter(
                    fn (ExportColumn $column): bool => in_array($column->getName(), $visibleTableColumnNames) && $column->isEnabledByDefault(),
                ),
            )
            ->mapWithKeys(fn (ExportColumn $column): array => [$column->getName() => $column->getLabel()])
            ->all();
    }
}
