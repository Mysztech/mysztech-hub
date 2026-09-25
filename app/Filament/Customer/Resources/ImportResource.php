<?php

namespace App\Filament\Customer\Resources;

use App\Enums\PermissionEnum;
use App\Filament\Customer\Resources\ImportResource\Pages;
use App\Models\Item;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Imports\Models\Import;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ImportResource extends Resource
{
    protected static ?string $model = Import::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static ?int $navigationSort = 99;

    protected static string|\UnitEnum|null $navigationGroup = 'Logs';

    /** Statuses of an import that is still running. */
    public const ACTIVE_STATUSES = ['pending', 'processing'];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        // Anyone who can import items must be able to read why rows failed.
        return $user->can(PermissionEnum::EditGeneralSettings()->value)
            || $user->can('create', Item::class);
    }

    public static function getModelLabel(): string
    {
        return 'Import';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Import History';
    }

    public static function getNavigationLabel(): string
    {
        return 'Import History';
    }

    /**
     * A user only ever sees their own imports. Applied to the record query (not just the
     * table) so the view and delete pages cannot be reached by guessing another id.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', Auth::id());
    }

    /**
     * pending, processing, completed, failed or cancelled.
     */
    public static function statusOf(Import $import): string
    {
        $status = $import->processing_status;

        if (in_array($status, ['failed', 'cancelled'], true)) {
            return $status;
        }

        if ($import->completed_at) {
            return 'completed';
        }

        if ($import->processed_rows > 0) {
            return 'processing';
        }

        return $status ?: 'pending';
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'pending' => 'Pending',
            'processing' => 'Processing',
            'completed' => 'Completed',
            'failed' => 'Failed',
            'cancelled' => 'Cancelled',
            default => $status,
        };
    }

    public static function statusColor(string $status): string
    {
        return match ($status) {
            'pending', 'cancelled' => 'gray',
            'processing' => 'warning',
            'completed' => 'success',
            'failed' => 'danger',
            default => 'info',
        };
    }

    /**
     * The rows that failed, with the reason for each. Imports made before the native
     * importer also logged created/updated/warning activity in this table; those are not failures.
     */
    public static function failedRows(Import $import): HasMany
    {
        return $import->failedRows()->where(
            fn (Builder $query) => $query->whereNull('data->type')->orWhere('data->type', 'error')
        );
    }

    public static function importerLabel(?string $importer): string
    {
        return Str::of(class_basename((string) $importer))->replace('Importer', '')->toString();
    }

    public static function hasActiveImports(): bool
    {
        return static::getEloquentQuery()->whereIn('processing_status', static::ACTIVE_STATUSES)->exists();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),

                TextColumn::make('user.name')
                    ->label('Uploaded By')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('importer')
                    ->label('Import Type')
                    ->formatStateUsing(fn ($state) => static::importerLabel($state))
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('processing_status')
                    ->label('Status')
                    ->getStateUsing(fn (Import $record): string => static::statusOf($record))
                    ->badge()
                    ->color(fn (string $state): string => static::statusColor($state))
                    ->formatStateUsing(fn (string $state): string => static::statusLabel($state))
                    ->sortable(),

                TextColumn::make('file_name')
                    ->label('File Name')
                    ->searchable()
                    ->limit(30)
                    ->tooltip(fn (TextColumn $column): ?string => strlen((string) $column->getState()) > 30 ? $column->getState() : null),

                TextColumn::make('progress')
                    ->label('Progress')
                    ->alignCenter()
                    ->getStateUsing(function (Import $record): string {
                        if ($record->total_rows == 0) {
                            return '0%';
                        }

                        if (static::statusOf($record) === 'completed') {
                            return '100%';
                        }

                        return number_format(($record->processed_rows / $record->total_rows) * 100, 1).'%';
                    })
                    ->badge()
                    ->color(function (Import $record): string {
                        if (static::statusOf($record) === 'completed') {
                            return 'success';
                        }

                        if ($record->total_rows == 0) {
                            return 'gray';
                        }

                        $progress = ($record->processed_rows / $record->total_rows) * 100;

                        return match (true) {
                            $progress >= 75 => 'success',
                            $progress >= 50 => 'warning',
                            $progress >= 25 => 'info',
                            default => 'gray',
                        };
                    })
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderByRaw('(processed_rows / NULLIF(total_rows, 0)) '.$direction)),

                TextColumn::make('total_rows')
                    ->label('Total')
                    ->alignCenter()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('successful_rows')
                    ->label('Success')
                    ->alignCenter()
                    ->badge()
                    ->color('success')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('failed_rows_count')
                    ->label('Failed')
                    ->getStateUsing(fn (Import $record): int => $record->getFailedRowsCount())
                    ->alignCenter()
                    ->badge()
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'gray')
                    ->toggleable(),

                TextColumn::make('completed_at')
                    ->label('Completed')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable()
                    ->badge()
                    ->placeholder('Not completed')
                    ->color(fn ($state) => $state ? 'success' : 'warning'),

                TextColumn::make('created_at')
                    ->label('Started')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->poll(fn (): ?string => static::hasActiveImports() ? '2s' : null)
            ->filters([
                SelectFilter::make('importer')
                    ->label('Import Type')
                    ->options(fn (): array => static::getEloquentQuery()
                        ->distinct()
                        ->pluck('importer', 'importer')
                        ->map(fn (string $importer): string => static::importerLabel($importer))
                        ->all()),

                SelectFilter::make('processing_status')
                    ->label('Status')
                    ->options(collect(['pending', 'processing', 'completed', 'failed', 'cancelled'])
                        ->mapWithKeys(fn (string $status): array => [$status => static::statusLabel($status)])
                        ->all()),

                Filter::make('has_failures')
                    ->label('Has Failures')
                    ->query(fn (Builder $query): Builder => $query->whereHas(
                        'failedRows',
                        fn (Builder $failedRows) => $failedRows->where(
                            fn (Builder $rows) => $rows->whereNull('data->type')->orWhere('data->type', 'error')
                        )
                    ))
                    ->toggle(),
            ])
            ->recordActions([
                Action::make('cancel')
                    ->label('Cancel')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Import $record): bool => ! $record->completed_at && in_array($record->processing_status, static::ACTIVE_STATUSES, true))
                    ->requiresConfirmation()
                    ->modalHeading('Cancel this import?')
                    ->modalDescription('The import is marked as cancelled so a new one can be started. Rows that were already imported are kept.')
                    ->action(function (Import $record): void {
                        $record->update(['processing_status' => 'cancelled']);

                        Notification::make()
                            ->title('Import Cancelled')
                            ->success()
                            ->send();
                    }),

                Action::make('download_failed')
                    ->label('Download Failed Rows')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('danger')
                    ->visible(fn (Import $record): bool => static::failedRows($record)->exists())
                    ->url(fn (Import $record): string => route('filament.imports.failed-rows.download', ['import' => $record]))
                    ->openUrlInNewTab(),

                ViewAction::make(),

                DeleteAction::make()
                    ->visible(fn (Import $record): bool => $record->completed_at || ! in_array($record->processing_status, static::ACTIVE_STATUSES, true)),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListImports::route('/'),
            'view' => Pages\ViewImport::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
