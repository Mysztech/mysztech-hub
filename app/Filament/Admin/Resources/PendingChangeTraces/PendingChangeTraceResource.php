<?php

namespace App\Filament\Admin\Resources\PendingChangeTraces;

use App\Filament\Admin\Resources\PendingChangeTraces\Pages\ListPendingChangeTraces;
use App\Filament\Admin\Resources\PendingChangeTraces\Pages\RepeatedPendingChanges;
use App\Filament\Admin\Resources\PendingChangeTraces\Pages\StaleChanges;
use App\Models\PendingChangeTrace;
use App\Services\PendingChangeTraceReport;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Every change a POS device pushed through PendingChangesService, with what
 * the server did with it. Super admins only: rows carry device, user and IP
 * details. See also RepeatedPendingChanges for the per-record counts.
 */
class PendingChangeTraceResource extends Resource
{
    protected static ?string $model = PendingChangeTrace::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-magnifying-glass-circle';

    protected static string|\UnitEnum|null $navigationGroup = 'Logs';

    protected static ?string $navigationLabel = 'Sync Change Traces';

    protected static ?string $modelLabel = 'sync change trace';

    protected static ?int $navigationSort = 12;

    /**
     * Same rule as the Developer Tools page. Guard is explicit because this
     * can be evaluated outside a panel request, where the default is "web".
     */
    public static function canAccess(): bool
    {
        return Auth::guard('admin')->user()?->isAdmin() ?? false;
    }

    public static function canViewAny(): bool
    {
        return static::canAccess();
    }

    public static function canView($record): bool
    {
        return static::canAccess();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    /**
     * @return array<string, string>
     */
    public static function modelOptions(): array
    {
        return PendingChangeTrace::query()
            ->distinct()
            ->orderBy('model_name')
            ->pluck('model_name', 'model_name')
            ->all();
    }

    public static function table(Table $table): Table
    {
        return $table
            // created_at only has one-second precision, and a sync request writes
            // many rows in the same second. The trace id is a ULID generated in
            // processing order, so it breaks the ties: without it, rows from
            // one request come back in arbitrary order and the sequence
            // (e.g. which record the server saw first) cannot be read.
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

                TextColumn::make('operation')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'deleted' => 'danger',
                        'created' => 'success',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('outcome')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => PendingChangeTrace::outcomeLabels()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => PendingChangeTrace::outcomeColor($state))
                    ->sortable(),

                TextColumn::make('pos_device_id')
                    ->label('POS device')
                    ->searchable()
                    ->limit(14)
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('token_name')
                    ->label('Token')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('token_id')
                    ->label('Token ID')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('user_id')
                    ->label('User ID')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('change_id')
                    ->label('Change ID')
                    ->searchable()
                    ->copyable()
                    ->limit(14)
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('batch_id')
                    ->label('Batch')
                    ->searchable()
                    ->copyable()
                    ->limit(14)
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('ip_address')
                    ->label('IP')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('model_name')
                    ->label('Model')
                    ->options(fn (): array => static::modelOptions())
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
                    ->native(false),

                // Exact match (a search would also hit ids that merely contain
                // the digits). The "Same Token ID" row button links here.
                Filter::make('token_id')
                    ->schema([
                        TextInput::make('token_id')->label('Token ID'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(filled($data['token_id'] ?? null), fn (Builder $query): Builder => $query->where('token_id', trim((string) $data['token_id']))))
                    ->indicateUsing(fn (array $data): array => filled($data['token_id'] ?? null) ? ['Token ID: '.trim((string) $data['token_id'])] : []),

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
                Action::make('sameRecord')
                    ->label('Same record')
                    ->icon('heroicon-o-magnifying-glass')
                    ->url(fn (PendingChangeTrace $record): string => static::getUrl('index', ['search' => $record->model_id])),

                // Every change from the same sync request, e.g. to see the order
                // the server received a sale and its items in. Click "Time" to
                // flip to oldest first.
                Action::make('sameBatch')
                    ->label('Same batch')
                    ->icon('heroicon-o-queue-list')
                    ->url(fn (PendingChangeTrace $record): string => static::getUrl('index', ['search' => $record->batch_id])),

                // Everything sent with the same login token, i.e. one device's session.
                Action::make('sameToken')
                    ->label('Same Token ID')
                    ->icon('heroicon-o-key')
                    ->visible(fn (PendingChangeTrace $record): bool => filled($record->token_id))
                    ->url(fn (PendingChangeTrace $record): string => static::getUrl('index', [
                        'filters' => ['token_id' => ['token_id' => $record->token_id]],
                    ])),

                ViewAction::make()
                    ->slideOver()
                    ->modalWidth(Width::ExtraLarge)
                    ->schema(static::detailSchema())
                    ->extraModalFooterActions(fn (PendingChangeTrace $record): array => static::copyDetailsFooterActions($record)),
            ]);
    }

    /**
     * A "Copy details" button for the View slide-over: puts a plain-text
     * report of the whole trace (who sent it, what the server did, the fields
     * that differ, the stored row and the received payload) on the clipboard,
     * to paste to an AI or into a ticket.
     *
     * The copy runs in the browser, so the button works on any page that shows
     * the slide-over without a Livewire round trip or a page-level listener.
     *
     * @return array<int, Action>
     */
    public static function copyDetailsFooterActions(PendingChangeTrace $record): array
    {
        $text = json_encode(
            PendingChangeTraceReport::forEvent($record),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR,
        );

        // Falls back to a hidden textarea when the clipboard API is unavailable
        // (plain http, or permission denied), as on the Repeated records page.
        $handler = <<<JS
        (async () => {
            const text = {$text}
            let copied = false
            try {
                await navigator.clipboard.writeText(text)
                copied = true
            } catch (error) {
                try {
                    const field = document.createElement('textarea')
                    field.value = text
                    field.setAttribute('readonly', '')
                    field.style.cssText = 'position:fixed;opacity:0'
                    document.body.appendChild(field)
                    field.select()
                    copied = document.execCommand('copy')
                    document.body.removeChild(field)
                } catch (fallbackError) {
                    copied = false
                }
            }
            const notification = new FilamentNotification().title(copied ? 'Copied to clipboard' : 'Could not copy')
            copied
                ? notification.body(text.split('\\n').length + ' lines of trace details.').success().send()
                : notification.body('The browser blocked clipboard access. Allow it for this site and try again.').danger().send()
        })()
        JS;

        return [
            Action::make('copyDetails')
                ->label('Copy details')
                ->icon('heroicon-o-clipboard-document')
                ->color('gray')
                ->alpineClickHandler($handler),
        ];
    }

    /**
     * The slide-over shown for one trace row, shared by the events and stale pages.
     *
     * @return array<int, mixed>
     */
    public static function detailSchema(): array
    {
        return [
            Section::make('Change')
                ->schema([
                    TextEntry::make('created_at')->label('Time')->dateTime('d/m/Y h:i:s.v A'),
                    TextEntry::make('model_name')->label('Model')->badge(),
                    TextEntry::make('model_id')->label('Record ID')->copyable(),
                    TextEntry::make('operation')->badge(),
                    TextEntry::make('outcome')
                        ->badge()
                        ->formatStateUsing(fn (?string $state): string => PendingChangeTrace::outcomeLabels()[$state] ?? (string) $state)
                        ->color(fn (?string $state): string => PendingChangeTrace::outcomeColor($state)),
                    TextEntry::make('detail')->placeholder('—')->columnSpanFull(),
                    TextEntry::make('change_id')->label('Change ID')->copyable()->placeholder('—'),
                    TextEntry::make('batch_id')->label('Batch ID')->copyable(),
                ])
                ->columns(2),

            Section::make('Server row vs received')
                ->description('The row as the server had it, next to what the device sent. Highlighted fields differ.')
                ->schema([
                    ViewEntry::make('comparison')
                        ->hiddenLabel()
                        ->view('filament.admin.pending-change-traces.comparison')
                        ->columnSpanFull(),
                ])
                ->visible(fn (PendingChangeTrace $record): bool => filled($record->meta['existing'] ?? null) || filled($record->meta['received'] ?? null)),

            Section::make('Who sent it')
                ->schema([
                    TextEntry::make('pos_device_id')->label('POS device')->placeholder('—'),
                    TextEntry::make('token_name')->label('Token')->placeholder('—'),
                    TextEntry::make('token_id')->label('Token ID')->placeholder('—'),
                    TextEntry::make('user_id')->label('User ID')->placeholder('—'),
                    TextEntry::make('company_id')->label('Company ID')->placeholder('—'),
                    TextEntry::make('ip_address')->label('IP')->placeholder('—'),
                    TextEntry::make('user_agent')->label('User agent')->placeholder('—')->columnSpanFull(),
                ])
                ->columns(2),

            Section::make('Context')
                ->schema([
                    // A single state string: an array state would be split into one
                    // item per top-level key and lose the JSON structure. The
                    // server row and received payload are in the comparison above.
                    TextEntry::make('meta_json')
                        ->label('')
                        ->columnSpanFull()
                        ->state(function (PendingChangeTrace $record): string {
                            $state = Arr::except($record->meta ?? [], ['existing', 'received']);
                            $formatted = empty($state)
                                ? 'N/A'
                                : json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

                            return '<div style="background-color: #1e1e1e; color: #d4d4d4; padding: 1rem; border-radius: 0.5rem; overflow-x: auto; white-space: pre-wrap; word-break: break-word; font-family: monospace; font-size: 0.875rem;">'
                                .htmlspecialchars((string) $formatted, ENT_QUOTES, 'UTF-8')
                                .'</div>';
                        })
                        ->html(),
                ]),
        ];
    }

    /**
     * The "Delete all" header button shared by the trace pages. Deletes every
     * trace, whatever the current filters, and reloads the page it was pressed
     * on so its stats and counts refresh.
     */
    public static function deleteAllAction(string $redirectUrl): Action
    {
        return Action::make('deleteAll')
            ->label('Delete all')
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->authorize(fn (): bool => static::canAccess())
            ->requiresConfirmation()
            ->modalHeading('Delete all sync change traces?')
            ->modalDescription(fn (): string => sprintf(
                'This permanently deletes all %s trace(s), including the stored rows and payloads, not just the rows shown or matching the current filters. It cannot be undone.',
                number_format(PendingChangeTrace::query()->count()),
            ))
            ->modalSubmitActionLabel('Delete all')
            ->action(function (Component $livewire) use ($redirectUrl): void {
                $deleted = PendingChangeTrace::query()->delete();

                Notification::make()
                    ->success()
                    ->title('Sync change traces deleted')
                    ->body(number_format($deleted).' trace(s) removed.')
                    ->send();

                $livewire->redirect($redirectUrl);
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPendingChangeTraces::route('/'),
            'repeated' => RepeatedPendingChanges::route('/repeated'),
            'stale' => StaleChanges::route('/stale'),
        ];
    }
}
