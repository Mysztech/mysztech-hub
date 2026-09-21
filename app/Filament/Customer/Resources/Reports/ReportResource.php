<?php

namespace App\Filament\Customer\Resources\Reports;

use App\Enums\ReportStatusEnum;
use App\Enums\ReportTypeEnum;
use App\Filament\Customer\Resources\Reports\Pages\ListReports;
use App\Models\Report;
use App\Services\Reports\DataExport;
use App\Services\Reports\ItemsExport;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Every generated report (the items export and the data exports of the sales, customer and inventory
 * pages) is kept here so it can be downloaded again later.
 */
class ReportResource extends Resource
{
    protected static ?string $model = Report::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-arrow-down';

    protected static string|\UnitEnum|null $navigationGroup = 'Report';

    protected static ?int $navigationSort = 90;

    protected static ?string $slug = 'reports';

    /**
     * The permissions that let a user start an export somewhere in the panel: items, the sales pages
     * (sales, receipts, shifts), customers and inventory. Keep config/permission-routes.php in step,
     * since its route guard sends anyone else away from this page.
     *
     * @return array<int, string>
     */
    public static function exportPermissions(): array
    {
        return collect(ReportTypeEnum::cases())
            ->map(fn (ReportTypeEnum $type): string => $type->permission())
            ->unique()
            ->values()
            ->all();
    }

    public static function canAccess(): bool
    {
        // Anyone who can start an export can open the page their reports land on; each user only
        // ever sees the reports they generated themselves.
        return (bool) Auth::user()?->hasAnyPermission(static::exportPermissions());
    }

    public static function canCreate(): bool
    {
        // There is no create page: a report is made with the Create New Report action on the list,
        // or with the Export button on the page that owns the data.
        return false;
    }

    public static function getModelLabel(): string
    {
        return 'Report';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Reports';
    }

    /**
     * A user only sees their own reports. Applied to the record query (not just the table) so a
     * report of somebody else cannot be reached by guessing its id.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', Auth::id());
    }

    public static function hasActiveReports(): bool
    {
        return static::getEloquentQuery()
            ->where('status', ReportStatusEnum::Generating->value)
            ->where('created_at', '>', now()->subMinutes(Report::STALE_AFTER_MINUTES))
            ->exists();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll(fn (): ?string => static::hasActiveReports() ? '3s' : null)
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No reports yet')
            ->emptyStateDescription('Use Create New Report to make one. Reports, and exports started from the other pages, are kept here so you can download them again.')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Requested')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('type')
                    ->label('Report')
                    ->formatStateUsing(fn (ReportTypeEnum $state): string => $state->label()),

                TextColumn::make('filename')
                    ->label('File')
                    ->searchable()
                    ->placeholder('-'),

                TextColumn::make('total_rows')
                    ->label('Rows')
                    ->numeric()
                    ->placeholder('-'),

                TextColumn::make('status')
                    ->badge()
                    ->state(fn (Report $record): ReportStatusEnum => $record->displayStatus())
                    ->formatStateUsing(fn (ReportStatusEnum $state): string => $state->label())
                    ->color(fn (ReportStatusEnum $state): string => $state->color())
                    ->tooltip(fn (Report $record): ?string => $record->displayStatus() === ReportStatusEnum::Failed
                        ? ($record->error ?: 'The report did not finish generating.')
                        : null),
            ])
            ->recordActions([
                Action::make('download')
                    ->label(fn (Report $record): string => 'Download '.strtoupper(pathinfo((string) $record->path, PATHINFO_EXTENSION)))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->visible(fn (Report $record): bool => $record->hasFile())
                    ->action(fn (Report $record): ?StreamedResponse => static::download($record, $record->path, $record->filename)),

                // Data exports keep a CSV next to the XLSX, as Filament's exports offered both.
                Action::make('downloadCsv')
                    ->label('Download CSV')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->visible(fn (Report $record): bool => $record->hasCsv())
                    ->action(fn (Report $record): ?StreamedResponse => static::download(
                        $record,
                        $record->csv_path,
                        pathinfo((string) $record->filename, PATHINFO_FILENAME).'.csv',
                    )),

                Action::make('regenerate')
                    ->label('Regenerate')
                    ->icon('heroicon-o-arrow-path')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading('Regenerate report')
                    ->modalDescription('A new file is generated with the same filters, from the items as they are now. The current file is kept.')
                    ->modalSubmitActionLabel('Regenerate')
                    ->visible(fn (Report $record): bool => ! $record->isGenerating())
                    ->action(function (Report $record): void {
                        if (Report::hasActive(Auth::id(), $record->type)) {
                            Notification::make()
                                ->title('A report is already being generated')
                                ->body('Please wait until it finishes.')
                                ->warning()
                                ->send();

                            return;
                        }

                        $record->type->isDataExport()
                            ? DataExport::regenerate($record, Auth::user())
                            : ItemsExport::request(Auth::user(), $record->filters ?? []);

                        Notification::make()
                            ->title('Report is being generated')
                            ->body('It will appear here when it is ready.')
                            ->success()
                            ->send();
                    }),

                DeleteAction::make()
                    ->modalDescription('The report and its file are deleted permanently.')
                    ->visible(fn (Report $record): bool => ! $record->isGenerating()),
            ]);
    }

    /**
     * Stream one of the report's stored files to the browser, or say it is gone. Checked once per
     * download rather than per row of the list, since on a bucket it is a request.
     */
    private static function download(Report $record, string $path, string $filename): ?StreamedResponse
    {
        $disk = Storage::disk($record->disk);

        if (! $disk->exists($path)) {
            Notification::make()
                ->title('File not available')
                ->body('This report\'s file is no longer in storage. Regenerate it to get a new one.')
                ->danger()
                ->send();

            return null;
        }

        return $disk->download($path, $filename);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReports::route('/'),
        ];
    }
}
