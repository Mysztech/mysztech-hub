<?php

namespace App\Filament\Customer\Resources;

use App\Enums\PermissionEnum;
use App\Filament\Customer\Resources\ImportResource\Pages;
use Filament\Actions\DeleteAction;
use Filament\Actions\Imports\Models\Import;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ImportResource extends Resource
{
    protected static ?string $model = Import::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static ?int $navigationSort = 99;

    protected static string|\UnitEnum|null $navigationGroup = 'Logs';

    public static function canAccess(): bool
    {
        return auth()->user()->can(PermissionEnum::EditGeneralSettings()->value);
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
                    ->formatStateUsing(function ($state) {
                        $className = class_basename($state);

                        return Str::of($className)->replace('Importer', '')->toString();
                    })
                    ->badge()
                    ->color('info')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->getStateUsing(function ($record) {
                        if ($record->completed_at) {
                            // Activity entries share the log table with errors; only type=error fails an import.
                            $failedCount = $record->failedRows()
                                ->where('data->type', 'error')
                                ->count();
                            if ($failedCount > 0 && $record->successful_rows === 0) {
                                return 'Failed';
                            }
                            if ($failedCount > 0) {
                                return 'Partial';
                            }

                            return 'Completed';
                        }

                        return 'Processing';
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Processing' => 'warning',
                        'Completed' => 'success',
                        'Partial' => 'warning',
                        'Failed' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('file_name')
                    ->label('File Name')
                    ->searchable()
                    ->limit(30),

                TextColumn::make('progress')
                    ->label('Progress')
                    ->alignCenter()
                    ->getStateUsing(function ($record) {
                        if ($record->total_rows == 0) {
                            return '0%';
                        }
                        if ($record->completed_at) {
                            return '100%';
                        }
                        $progress = ($record->processed_rows / $record->total_rows) * 100;

                        return number_format($progress, 1).'%';
                    })
                    ->badge()
                    ->color(function ($record) {
                        if ($record->completed_at) {
                            return 'success';
                        }
                        if ($record->total_rows == 0) {
                            return 'gray';
                        }
                        $progress = ($record->processed_rows / $record->total_rows) * 100;
                        if ($progress >= 75) {
                            return 'success';
                        }
                        if ($progress >= 50) {
                            return 'warning';
                        }

                        return 'gray';
                    }),

                TextColumn::make('successful_rows')
                    ->label('Success')
                    ->alignCenter()
                    ->badge()
                    ->color('success')
                    ->sortable(),

                TextColumn::make('failed_rows')
                    ->label('Failed')
                    ->alignCenter()
                    ->badge()
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'gray')
                    ->sortable()
                    ->getStateUsing(fn ($record) => $record->failedRows()->where('data->type', 'error')->count()),

                TextColumn::make('completed_at')
                    ->label('Completed')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Started')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(function (Builder $query) {
                $user = Auth::user();

                return $query->where('user_id', $user->id);
            })
            ->filters([
                Filter::make('completed')
                    ->label('Completed')
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('completed_at'))
                    ->toggle(),

                Filter::make('has_failures')
                    ->label('Has Failures')
                    ->query(fn (Builder $query): Builder => $query->whereHas(
                        'failedRows',
                        fn (Builder $failedRows) => $failedRows->where('data->type', 'error')
                    ))
                    ->toggle(),
            ])
            ->recordActions([
                ViewAction::make(),
                DeleteAction::make()
                    ->visible(fn ($record) => $record->completed_at !== null),
            ])
            ->toolbarActions([]);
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
