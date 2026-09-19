<?php

namespace App\Filament\Admin\Resources\PendingChangeTraces\Pages;

use App\Filament\Admin\Resources\PendingChangeTraces\PendingChangeTraceResource;
use App\Models\PendingChangeTrace;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Every change the server dropped as "stale" ("Ignoring stale pending change;
 * touching record to notify devices of the newer data"), with the row as the
 * server had it and what the device sent, so the cause can be checked later.
 *
 * A stale change is one whose updated_at is older than the server row's. That
 * is normal when two devices edit the same record; a gap of exactly a whole
 * timezone offset (8h) is not, and is flagged.
 */
class StaleChanges extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    protected static string $resource = PendingChangeTraceResource::class;

    protected string $view = 'filament.admin.pages.stale-changes';

    protected static ?string $title = 'Stale sync changes';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('events')
                ->label('All events')
                ->icon('heroicon-o-list-bullet')
                ->url(PendingChangeTraceResource::getUrl('index')),

            Action::make('repeated')
                ->label('Repeated records')
                ->icon('heroicon-o-arrow-path-rounded-square')
                ->url(PendingChangeTraceResource::getUrl('repeated')),

            PendingChangeTraceResource::deleteAllAction(PendingChangeTraceResource::getUrl('stale')),
        ];
    }

    /**
     * @return array{stale: int, records: int, timezone: int, topModel: ?string, topModelCount: int}
     */
    public function stats(): array
    {
        $stale = fn (): Builder => PendingChangeTrace::query()->where('outcome', PendingChangeTrace::OUTCOME_STALE_IGNORED);

        $top = $stale()
            ->select('model_name', DB::raw('count(*) as total'))
            ->groupBy('model_name')
            ->orderByDesc('total')
            ->first();

        return [
            'stale' => $stale()->count(),
            'records' => $stale()->distinct()->count('model_id'),
            'timezone' => $stale()->whereNotNull('meta->timezoneHint')->count(),
            'topModel' => $top?->model_name,
            'topModelCount' => (int) ($top?->total ?? 0),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(PendingChangeTrace::query()->where('outcome', PendingChangeTrace::OUTCOME_STALE_IGNORED))
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('created_at', 'desc')->orderBy('id', 'desc'))
            ->columns([
                TextColumn::make('created_at')
                    ->label('Time')
                    ->dateTime('d/m/Y h:i:s.v A')
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('created_at', $direction)->orderBy('id', $direction)),

                TextColumn::make('model_name')
                    ->label('Model')
                    ->badge()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('model_id')
                    ->label('Record ID')
                    ->searchable()
                    ->copyable()
                    ->limit(14)
                    ->tooltip(fn (PendingChangeTrace $record): string => $record->model_id),

                TextColumn::make('server_updated_at')
                    ->label('Server row updated_at')
                    ->state(fn (PendingChangeTrace $record): ?string => $record->meta['currentUpdatedAt'] ?? null)
                    ->placeholder('—'),

                TextColumn::make('device_updated_at')
                    ->label('Device sent updated_at')
                    ->state(fn (PendingChangeTrace $record): ?string => $record->meta['incomingUpdatedAt'] ?? null)
                    ->placeholder('—'),

                TextColumn::make('older_by')
                    ->label('Older by')
                    ->state(fn (PendingChangeTrace $record): ?string => str_replace(' older than the server row', '', (string) $record->staleForHumans()) ?: null)
                    ->badge()
                    ->color(fn (PendingChangeTrace $record): string => filled($record->meta['timezoneHint'] ?? null) ? 'danger' : 'gray')
                    ->placeholder('—'),

                TextColumn::make('timezone')
                    ->label('Timezone?')
                    ->state(fn (PendingChangeTrace $record): ?string => filled($record->meta['timezoneHint'] ?? null) ? 'Likely mismatch' : null)
                    ->badge()
                    ->color('warning')
                    ->tooltip(fn (PendingChangeTrace $record): ?string => $record->meta['timezoneHint'] ?? null)
                    ->placeholder('—'),

                TextColumn::make('changed_fields')
                    ->label('Fields that differ')
                    ->state(fn (PendingChangeTrace $record): array => array_keys((array) ($record->meta['changedFields'] ?? [])))
                    ->badge()
                    ->limitList(4)
                    ->placeholder('—'),

                TextColumn::make('pos_device_id')
                    ->label('Device (sent)')
                    ->searchable()
                    ->limit(12)
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('row_device')
                    ->label('Device (row)')
                    ->state(fn (PendingChangeTrace $record): ?string => $record->meta['modelPosDeviceId'] ?? null)
                    ->limit(12)
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('token_name')
                    ->label('Token')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('model_name')
                    ->label('Model')
                    ->options(fn (): array => PendingChangeTraceResource::modelOptions())
                    ->searchable()
                    ->native(false),

                PendingChangeTraceResource::outletFilter(),

                Filter::make('timezone_suspected')
                    ->label('Likely timezone mismatch only')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('meta->timezoneHint')),

                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('from')->label('From Date'),
                        DatePicker::make('until')->label('Until Date'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'], fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date))
                        ->when($data['until'], fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date)))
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
                    ->label('Compare')
                    ->slideOver()
                    ->modalWidth(Width::ExtraLarge)
                    ->schema(PendingChangeTraceResource::detailSchema())
                    ->extraModalFooterActions(fn (PendingChangeTrace $record): array => PendingChangeTraceResource::copyDetailsFooterActions($record)),

                Action::make('sameRecord')
                    ->label('Same record')
                    ->icon('heroicon-o-magnifying-glass')
                    ->url(fn (PendingChangeTrace $record): string => PendingChangeTraceResource::getUrl('index', ['search' => $record->model_id])),
            ])
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(25);
    }
}
