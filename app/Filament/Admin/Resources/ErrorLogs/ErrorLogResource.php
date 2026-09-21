<?php

namespace App\Filament\Admin\Resources\ErrorLogs;

use App\Filament\Admin\Resources\ErrorLogs\Pages\ListErrorLogs;
use App\Models\ErrorLog;
use Carbon\Carbon;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ErrorLogResource extends Resource
{
    protected static ?string $model = ErrorLog::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static string|\UnitEnum|null $navigationGroup = 'Logs';

    protected static ?string $navigationLabel = 'Error Logs';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                // No form schema needed for read-only resource
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Date & Time')
                    ->sortable()
                    ->dateTime('d/m/Y h:i A')
                    ->searchable(),

                TextColumn::make('device_name')
                    ->label('Device')
                    ->sortable()
                    ->searchable()
                    ->placeholder('N/A'),

                TextColumn::make('current_user_name')
                    ->label('User')
                    ->sortable()
                    ->searchable()
                    ->placeholder('N/A'),

                TextColumn::make('description')
                    ->label('Error Description')
                    ->searchable()
                    ->formatStateUsing(fn (?string $state): string => static::summarize($state))
                    ->limit(50)
                    ->copyable()
                    ->copyableState(fn (ErrorLog $record): string => static::formatDescription($record->description))
                    ->copyMessage('Error description copied')
                    ->tooltip(function (TextColumn $column): ?string {
                        $summary = static::summarize($column->getState());
                        if (strlen($summary) > 50) {
                            return $summary;
                        }

                        return null;
                    }),

                TextColumn::make('posDevice.name')
                    ->label('POS Device')
                    ->sortable()
                    ->searchable()
                    ->placeholder('N/A')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('user.name')
                    ->label('User Account')
                    ->sortable()
                    ->searchable()
                    ->placeholder('N/A')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('device_name')
                    ->options(fn () => ErrorLog::query()
                        ->whereNotNull('device_name')
                        ->distinct()
                        ->pluck('device_name', 'device_name')
                        ->toArray())
                    ->label('Device')
                    ->native(false)
                    ->searchable()
                    ->preload(),

                SelectFilter::make('current_user_name')
                    ->options(fn () => ErrorLog::query()
                        ->whereNotNull('current_user_name')
                        ->distinct()
                        ->pluck('current_user_name', 'current_user_name')
                        ->toArray())
                    ->label('User')
                    ->native(false)
                    ->searchable()
                    ->preload(),

                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('from')
                            ->label('From Date'),
                        DatePicker::make('until')
                            ->label('Until Date'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['from'] ?? null) {
                            $indicators[] = 'From: '.Carbon::parse($data['from'])->format('d/m/Y');
                        }
                        if ($data['until'] ?? null) {
                            $indicators[] = 'Until: '.Carbon::parse($data['until'])->format('d/m/Y');
                        }

                        return $indicators;
                    }),
            ])
            ->recordActions([
                ViewAction::make()
                    ->slideOver()
                    ->modalWidth(Width::Large)
                    ->schema([
                        Section::make('Error Details')
                            ->schema([
                                TextEntry::make('created_at')
                                    ->label('Date & Time')
                                    ->dateTime('d/m/Y h:i:s A'),

                                TextEntry::make('description')
                                    ->label('Error Description')
                                    ->columnSpanFull()
                                    ->copyable()
                                    ->copyableState(fn (ErrorLog $record): string => static::formatDescription($record->description))
                                    ->copyMessage('Error description copied')
                                    ->formatStateUsing(function (?string $state): string {
                                        $escaped = htmlspecialchars(static::formatDescription($state) ?: 'N/A', ENT_QUOTES, 'UTF-8');

                                        return '<div style="background-color: #1e1e1e; color: #d4d4d4; padding: 1rem; border-radius: 0.5rem; overflow-x: auto; white-space: pre-wrap; word-break: break-word; font-family: monospace; font-size: 0.875rem;">'.$escaped.'</div>';
                                    })
                                    ->html(),
                            ])
                            ->columns(2),

                        Section::make('Device Information')
                            ->schema([
                                TextEntry::make('device_name')
                                    ->label('Device Name')
                                    ->placeholder('N/A'),

                                TextEntry::make('posDevice.name')
                                    ->label('POS Device')
                                    ->placeholder('N/A'),
                            ])
                            ->columns(2),

                        Section::make('User Information')
                            ->schema([
                                TextEntry::make('current_user_name')
                                    ->label('Current User')
                                    ->placeholder('N/A'),

                                TextEntry::make('user.name')
                                    ->label('User Account')
                                    ->placeholder('N/A'),

                                TextEntry::make('user.email')
                                    ->label('User Email')
                                    ->placeholder('N/A'),
                            ])
                            ->columns(2),
                    ]),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Errors recorded by the server store a JSON object with the readable
     * text under "message"; anything else (device uploads) is shown as-is.
     */
    public static function summarize(?string $description): string
    {
        $decoded = json_decode((string) $description, true);

        if (is_array($decoded) && is_string($decoded['message'] ?? null)) {
            return $decoded['message'];
        }

        return (string) $description;
    }

    /**
     * The full description as plain text: JSON (even when encoded several
     * times over) is pretty-printed, anything else is returned untouched.
     */
    public static function formatDescription(?string $description): string
    {
        if (blank($description)) {
            return '';
        }

        $working = $description;

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $result = json_decode($working, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                break;
            }

            if (is_array($result)) {
                return json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            }

            if (! is_string($result)) {
                break;
            }

            $working = $result;
        }

        return $description;
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListErrorLogs::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }
}
