<?php

namespace App\Filament\Customer\Resources\Reports;

use App\Enums\ReportStatusEnum;
use App\Enums\ReportTypeEnum;
use App\Filament\Customer\Resources\Reports\Pages\ListReports;
use App\Models\Item;
use App\Models\Report;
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
 * Every generated report (currently items exports) is kept here so it can be downloaded again later.
 */
class ReportResource extends Resource
{
    protected static ?string $model = Report::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-arrow-down';

    protected static string|\UnitEnum|null $navigationGroup = 'Report';

    protected static ?int $navigationSort = 90;

    protected static ?string $slug = 'reports';

    public static function canAccess(): bool
    {
        // Reports are the exports of item data, so they follow who may manage items (the same rule
        // as the item import); each user only ever sees the reports they generated themselves.
        return (bool) Auth::user()?->can('create', Item::class);
    }

    public static function canCreate(): bool
    {
        // Reports are generated from the page that owns the data (e.g. Items), never created here.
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
            ->emptyStateDescription('Reports you generate, such as an items export from the Items page, are kept here so you can download them again.')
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
                    ->label('Download')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->visible(fn (Report $record): bool => $record->hasFile())
                    ->action(function (Report $record): ?StreamedResponse {
                        if (! $record->fileExists()) {
                            Notification::make()
                                ->title('File not available')
                                ->body('This report\'s file is no longer in storage. Regenerate it to get a new one.')
                                ->danger()
                                ->send();

                            return null;
                        }

                        return Storage::disk($record->disk)->download(
                            $record->path,
                            $record->filename,
                            ['Content-Type' => 'text/csv; charset=UTF-8'],
                        );
                    }),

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

                        ItemsExport::request(Auth::user(), $record->filters ?? []);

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

    public static function getPages(): array
    {
        return [
            'index' => ListReports::route('/'),
        ];
    }
}
