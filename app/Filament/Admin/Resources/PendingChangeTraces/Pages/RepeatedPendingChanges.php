<?php

namespace App\Filament\Admin\Resources\PendingChangeTraces\Pages;

use App\Filament\Admin\Resources\PendingChangeTraces\PendingChangeTraceResource;
use App\Models\PendingChangeTrace;
use App\Services\PendingChangeTraceReport;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Resources\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * The same trace rows, grouped per (model, record, operation): how many times
 * a device pushed the same delete/update/create for the same record, from how
 * many batches and devices, and how the server answered each time.
 *
 * "Times" versus "Distinct changes" tells a device re-sending one change
 * (times > distinct changes) apart from several different changes hitting the
 * same record (e.g. two devices working on it).
 */
class RepeatedPendingChanges extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    protected static string $resource = PendingChangeTraceResource::class;

    protected string $view = 'filament.admin.pages.repeated-pending-changes';

    protected static ?string $title = 'Repeated sync changes';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('events')
                ->label('All events')
                ->icon('heroicon-o-list-bullet')
                ->url(PendingChangeTraceResource::getUrl('index')),

            Action::make('stale')
                ->label('Stale changes')
                ->icon('heroicon-o-clock')
                ->url(PendingChangeTraceResource::getUrl('stale')),

            PendingChangeTraceResource::deleteAllAction(PendingChangeTraceResource::getUrl('repeated')),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->groupedQuery())
            ->defaultSort('times', 'desc')
            ->columns([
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

                TextColumn::make('operation')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'deleted' => 'danger',
                        'created' => 'success',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('times')
                    ->label('Times')
                    ->badge()
                    ->color(fn ($state): string => $state >= 5 ? 'danger' : ($state >= 2 ? 'warning' : 'gray'))
                    ->tooltip('How many times this operation reached the server for this record')
                    ->sortable(),

                TextColumn::make('distinct_changes')
                    ->label('Distinct changes')
                    ->tooltip('Different client change ids. Fewer than "Times" means a device re-sent the same change.')
                    ->sortable(),

                TextColumn::make('batches')
                    ->label('Batches')
                    ->tooltip('Different sync requests')
                    ->sortable(),

                TextColumn::make('devices')
                    ->label('Tokens')
                    ->tooltip('Different API tokens (one per logged-in device) that sent it')
                    ->sortable(),

                TextColumn::make('pos_devices')
                    ->label('POS devices')
                    ->tooltip('Different pos_device_id values in the payloads')
                    ->sortable(),

                TextColumn::make('outcomes')
                    ->label('Outcomes')
                    ->badge()
                    ->separator(',')
                    ->formatStateUsing(fn (?string $state): string => PendingChangeTrace::outcomeLabels()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => PendingChangeTrace::outcomeColor($state)),

                TextColumn::make('first_seen_at')
                    ->label('First seen')
                    ->dateTime('d/m/Y h:i:s.v A')
                    ->sortable(),

                TextColumn::make('last_seen_at')
                    ->label('Last seen')
                    ->dateTime('d/m/Y h:i:s.v A')
                    ->sortable(),
            ])
            ->filters([
                Filter::make('repeated_only')
                    ->label('Repeated only (2+ times)')
                    ->toggle()
                    ->default()
                    ->query(fn (Builder $query): Builder => $query->where('times', '>', 1)),

                SelectFilter::make('model_name')
                    ->label('Model')
                    ->options(fn (): array => PendingChangeTraceResource::modelOptions())
                    ->searchable()
                    ->native(false),

                SelectFilter::make('operation')
                    ->options([
                        'created' => 'created',
                        'updated' => 'updated',
                        'deleted' => 'deleted',
                    ])
                    ->native(false),

                SelectFilter::make('outcome')
                    ->options(PendingChangeTrace::outcomeLabels())
                    ->native(false)
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->where('outcomes', 'like', '%'.$data['value'].'%')
                        : $query),

                Filter::make('last_seen_at')
                    ->schema([
                        DatePicker::make('from')->label('Last seen from'),
                        DatePicker::make('until')->label('Last seen until'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'], fn (Builder $query, $date): Builder => $query->whereDate('last_seen_at', '>=', $date))
                        ->when($data['until'], fn (Builder $query, $date): Builder => $query->whereDate('last_seen_at', '<=', $date)))
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];

                        if ($data['from'] ?? null) {
                            $indicators[] = 'Last seen from: '.Carbon::parse($data['from'])->format('d/m/Y');
                        }

                        if ($data['until'] ?? null) {
                            $indicators[] = 'Last seen until: '.Carbon::parse($data['until'])->format('d/m/Y');
                        }

                        return $indicators;
                    }),
            ])
            ->recordActions([
                Action::make('events')
                    ->label('Events')
                    ->icon('heroicon-o-list-bullet')
                    ->url(fn (PendingChangeTrace $record): string => PendingChangeTraceResource::getUrl('index', [
                        'search' => $record->model_id,
                        'filters' => ['operation' => ['value' => $record->operation]],
                    ])),

                // Puts a plain-text report of every event for this record and
                // operation on the clipboard, to paste into a chat or ticket.
                // The browser does the copying (see the listener in the page view).
                Action::make('copy')
                    ->label('Copy')
                    ->icon('heroicon-o-clipboard-document')
                    ->action(function (PendingChangeTrace $record, Component $livewire): void {
                        $livewire->dispatch(
                            'copy-to-clipboard',
                            text: PendingChangeTraceReport::forGroup($record->model_name, $record->model_id, $record->operation),
                        );
                    }),
            ])
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(25);
    }

    /**
     * The grouping is done in a subquery so the outer query is a plain table
     * of rows: sorting and filtering on the aggregates (times, outcomes, ...)
     * are ordinary column operations, and counting/paginating is correct.
     * min(id) gives every group a unique record key for Filament.
     */
    protected function groupedQuery(): Builder
    {
        $grouped = PendingChangeTrace::query()
            ->selectRaw('min(id) as id')
            ->addSelect('model_name', 'model_id', 'operation')
            ->selectRaw('count(*) as times')
            ->selectRaw('count(distinct change_id) as distinct_changes')
            ->selectRaw('count(distinct batch_id) as batches')
            ->selectRaw('count(distinct token_id) as devices')
            ->selectRaw('count(distinct pos_device_id) as pos_devices')
            ->selectRaw($this->outcomesAggregate().' as outcomes')
            ->selectRaw('min(created_at) as first_seen_at')
            ->selectRaw('max(created_at) as last_seen_at')
            ->groupBy('model_name', 'model_id', 'operation');

        return PendingChangeTrace::query()->fromSub($grouped, (new PendingChangeTrace)->getTable());
    }

    /**
     * Comma-separated distinct outcomes of a group. string_agg is Postgres;
     * group_concat is the SQLite equivalent (used by the test database).
     */
    protected function outcomesAggregate(): string
    {
        return DB::connection((new PendingChangeTrace)->getConnectionName())->getDriverName() === 'sqlite'
            ? 'group_concat(distinct outcome)'
            : "string_agg(distinct outcome, ',')";
    }
}
