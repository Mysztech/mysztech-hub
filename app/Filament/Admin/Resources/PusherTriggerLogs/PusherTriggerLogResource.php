<?php

namespace App\Filament\Admin\Resources\PusherTriggerLogs;

use App\Filament\Admin\Actions\CopyToClipboardAction;
use App\Filament\Admin\Filters\OutletFilter;
use App\Filament\Admin\Resources\PusherTriggerLogs\Pages\ListPusherTriggerLogs;
use App\Models\PusherTriggerLog;
use App\Models\Shift;
use App\Services\PusherTriggerComparison;
use App\Services\PusherTriggerLogReport;
use Carbon\Carbon;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PusherTriggerLogResource extends Resource
{
    protected static ?string $model = PusherTriggerLog::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bolt';

    protected static string|\UnitEnum|null $navigationGroup = 'Logs';

    protected static ?string $navigationLabel = 'Pusher Trigger Logs';

    protected static ?int $navigationSort = 11;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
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
                    ->dateTime('d/m/Y h:i:s A')
                    ->searchable(),

                TextColumn::make('category')
                    ->label('Category')
                    ->badge()
                    ->sortable()
                    ->searchable(),

                TextColumn::make('event_name')
                    ->label('Event')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => PusherTriggerLog::statusLabels()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => PusherTriggerLog::statusColor($state))
                    ->sortable(),

                TextColumn::make('error_message')
                    ->label('Error')
                    ->limit(60)
                    ->tooltip(fn (PusherTriggerLog $record): ?string => $record->error_message)
                    ->placeholder('—')
                    ->searchable(),

                TextColumn::make('payload_bytes')
                    ->label('Payload')
                    ->formatStateUsing(fn ($state): string => $state ? number_format((int) $state).' B' : '—')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('channels')
                    ->label('Channels')
                    ->badge()
                    ->limitList(3)
                    ->toggleable(isToggledHiddenByDefault: true),

                IconColumn::make('is_duplicate')
                    ->label('Duplicate?')
                    ->boolean()
                    ->trueIcon('heroicon-o-document-duplicate')
                    ->falseIcon('heroicon-o-check-circle')
                    ->trueColor('warning')
                    ->falseColor('success')
                    ->sortable(),

                TextColumn::make('event_class')
                    ->label('Event Class')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->options(fn () => PusherTriggerLog::query()
                        ->distinct()
                        ->orderBy('category')
                        ->pluck('category', 'category')
                        ->toArray())
                    ->label('Category')
                    ->native(false)
                    ->searchable()
                    ->preload(),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options(PusherTriggerLog::statusLabels())
                    ->native(false),

                TernaryFilter::make('is_duplicate')
                    ->label('Duplicate triggers'),

                static::outletFilter(),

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
                    ->modalWidth(Width::ExtraLarge)
                    ->extraModalFooterActions(fn (PusherTriggerLog $record): array => [
                        CopyToClipboardAction::make(PusherTriggerLogReport::forLog($record)),
                    ])
                    ->schema([
                        Section::make('Trigger Details')
                            ->schema([
                                TextEntry::make('created_at')
                                    ->label('Date & Time')
                                    ->dateTime('d/m/Y h:i:s A'),

                                TextEntry::make('category')
                                    ->label('Category')
                                    ->badge(),

                                TextEntry::make('event_name')
                                    ->label('Event'),

                                TextEntry::make('event_class')
                                    ->label('Event Class'),

                                TextEntry::make('status')
                                    ->label('Status')
                                    ->badge()
                                    ->formatStateUsing(fn (?string $state): string => PusherTriggerLog::statusLabels()[$state] ?? (string) $state)
                                    ->color(fn (?string $state): string => PusherTriggerLog::statusColor($state)),

                                TextEntry::make('payload_bytes')
                                    ->label('Payload size')
                                    ->formatStateUsing(fn ($state): string => number_format((int) $state).' bytes')
                                    ->placeholder('N/A'),

                                TextEntry::make('error_class')
                                    ->label('Error type')
                                    ->visible(fn ($record) => filled($record->error_class))
                                    ->columnSpanFull(),

                                TextEntry::make('error_message')
                                    ->label('Error')
                                    ->color('danger')
                                    ->visible(fn ($record) => filled($record->error_message))
                                    ->columnSpanFull(),

                                TextEntry::make('channels')
                                    ->label('Channels')
                                    ->badge()
                                    ->placeholder('None'),

                                TextEntry::make('is_duplicate')
                                    ->label('Duplicate Trigger')
                                    ->formatStateUsing(fn ($state) => $state ? 'Yes' : 'No')
                                    ->badge()
                                    ->color(fn ($state) => $state ? 'warning' : 'success'),

                                TextEntry::make('duplicateOf.created_at')
                                    ->label('Original Trigger At')
                                    ->dateTime('d/m/Y h:i:s A')
                                    ->placeholder('N/A')
                                    ->visible(fn ($record) => (bool) $record->duplicate_of_id),
                            ])
                            ->columns(2),

                        Section::make('Broadcast vs server row now')
                            ->description('What the devices were sent, next to the same record as the server has it now. Highlighted fields differ.')
                            ->schema([
                                ViewEntry::make('comparison')
                                    ->hiddenLabel()
                                    ->view('filament.admin.pusher-trigger-logs.comparison')
                                    ->columnSpanFull(),
                            ])
                            ->visible(fn (PusherTriggerLog $record): bool => app(PusherTriggerComparison::class)->isComparable($record)),

                        Section::make('Payload')
                            ->schema([
                                TextEntry::make('payload')
                                    ->label('')
                                    ->columnSpanFull()
                                    ->formatStateUsing(function ($state) {
                                        if (empty($state)) {
                                            return '<div style="background-color: #1e1e1e; color: #d4d4d4; padding: 1rem; border-radius: 0.5rem; font-family: monospace; font-size: 0.875rem;">N/A</div>';
                                        }

                                        $formatted = json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                                        $escaped = htmlspecialchars($formatted, ENT_QUOTES, 'UTF-8');

                                        return '<div style="background-color: #1e1e1e; color: #d4d4d4; padding: 1rem; border-radius: 0.5rem; overflow-x: auto; white-space: pre-wrap; word-break: break-word; font-family: monospace; font-size: 0.875rem;">'.$escaped.'</div>';
                                    })
                                    ->html(),
                            ]),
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
     * Logs have no outlet column: a broadcast goes to "private-shift-<id>"
     * channels, one per open shift, so it belongs to an outlet when one of the
     * channels is a shift of that outlet that was still open when the event
     * fired. Events that are not pushed to shift channels (e.g. a staff role
     * change, which goes to a user channel) never match.
     */
    public static function outletFilter(): SelectFilter
    {
        return OutletFilter::make(function (Builder $query, string $outletId): Builder {
            $logs = (new PusherTriggerLog)->getTable();
            $shifts = (new Shift)->getTable();

            return $query->whereExists(fn ($shift) => $shift
                ->selectRaw('1')
                ->from($shifts)
                ->where("{$shifts}.outlet_id", $outletId)
                ->where(fn ($open) => $open
                    ->whereNull("{$shifts}.closed_at")
                    ->orWhereColumn("{$shifts}.closed_at", '>=', "{$logs}.created_at"))
                // The channel list is JSON text: ["private-shift-A","private-shift-B"].
                // The closing quote stops one id matching as the start of another.
                ->whereRaw("CAST({$logs}.channels AS TEXT) LIKE '%private-shift-' || CAST({$shifts}.id AS TEXT) || '\"%'"));
        });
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
            'index' => ListPusherTriggerLogs::route('/'),
        ];
    }
}
