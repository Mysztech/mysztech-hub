<?php

namespace App\Filament\Admin\Resources\DebugReports;

use Filament\Schemas\Schema;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Support\Enums\Width;
use Filament\Schemas\Components\Section;
use Filament\Notifications\Notification;
use App\Filament\Admin\Resources\DebugReports\Pages\ListDebugReports;
use App\Filament\Admin\Resources\DebugReports\Pages\EditDebugReport;
use App\Models\DebugReport;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DateTimePicker;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class DebugReportResource extends Resource
{
    protected static ?string $model = DebugReport::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-bug-ant';

    protected static string | \UnitEnum | null $navigationGroup = 'Support';

    protected static ?string $navigationLabel = 'Debug Reports';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Report Information')
                    ->schema([
                        TextInput::make('user_name')
                            ->label('User Name')
                            ->disabled(),
                        Select::make('user_id')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->disabled(),
                        Select::make('outlet_id')
                            ->relationship('outlet', 'name')
                            ->searchable()
                            ->preload()
                            ->disabled(),
                        TextInput::make('device_id')
                            ->label('Device ID')
                            ->disabled(),
                    ])
                    ->columns(2),

                Section::make('Issue Details')
                    ->schema([
                        Textarea::make('issue_description')
                            ->label('Issue Description')
                            ->rows(4)
                            ->disabled()
                            ->columnSpanFull(),
                        Select::make('status')
                            ->options([
                                'pending' => 'Pending',
                                'investigating' => 'Investigating',
                                'resolved' => 'Resolved',
                            ])
                            ->required()
                            ->default('pending')
                            ->native(false),
                    ]),

                Section::make('Technical Information')
                    ->schema([
                        TextInput::make('app_version')
                            ->label('App Version')
                            ->disabled(),
                        TextInput::make('platform')
                            ->disabled(),
                        TextInput::make('platform_version')
                            ->label('Platform Version')
                            ->disabled(),
                        TextInput::make('log_count')
                            ->label('Log Count')
                            ->numeric()
                            ->disabled(),
                    ])
                    ->columns(2)
                    ->collapsed(),

                Section::make('Timing')
                    ->schema([
                        DateTimePicker::make('started_at')
                            ->label('Recording Started')
                            ->disabled(),
                        DateTimePicker::make('ended_at')
                            ->label('Recording Ended')
                            ->disabled(),
                    ])
                    ->columns(2)
                    ->collapsed(),

                Section::make('Admin Actions')
                    ->schema([
                        Select::make('assigned_to')
                            ->label('Assigned To')
                            ->relationship('assignedAdmin', 'name')
                            ->searchable()
                            ->preload()
                            ->placeholder('Select admin')
                            ->native(false),
                        Textarea::make('admin_notes')
                            ->label('Admin Notes')
                            ->rows(3)
                            ->placeholder('Add notes about investigation or resolution...')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'pending' => 'warning',
                        'investigating' => 'primary',
                        'resolved' => 'success',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('user_name')
                    ->label('User')
                    ->searchable()
                    ->sortable()
                    ->placeholder('N/A'),

                TextColumn::make('outlet.name')
                    ->label('Outlet')
                    ->searchable()
                    ->sortable()
                    ->placeholder('N/A')
                    ->toggleable(),

                TextColumn::make('device_id')
                    ->label('Device')
                    ->searchable()
                    ->placeholder('N/A')
                    ->toggleable(),

                TextColumn::make('platform')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'android' => 'success',
                        'ios' => 'info',
                        'macos' => 'gray',
                        default => 'warning',
                    })
                    ->sortable()
                    ->placeholder('N/A')
                    ->toggleable(),

                TextColumn::make('app_version')
                    ->label('Version')
                    ->placeholder('N/A')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('log_count')
                    ->label('Logs')
                    ->numeric()
                    ->sortable()
                    ->placeholder('0')
                    ->toggleable(),

                TextColumn::make('assignedAdmin.name')
                    ->label('Assigned To')
                    ->placeholder('Unassigned')
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Submitted')
                    ->dateTime('d/m/Y h:i A')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'investigating' => 'Investigating',
                        'resolved' => 'Resolved',
                    ])
                    ->native(false),

                SelectFilter::make('platform')
                    ->options([
                        'android' => 'Android',
                        'ios' => 'iOS',
                        'macos' => 'macOS',
                    ])
                    ->native(false),

                SelectFilter::make('outlet_id')
                    ->relationship('outlet', 'name')
                    ->searchable()
                    ->preload()
                    ->label('Outlet')
                    ->native(false),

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
                                fn(Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['until'],
                                fn(Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['from'] ?? null) {
                            $indicators[] = 'From: ' . Carbon::parse($data['from'])->format('d/m/Y');
                        }
                        if ($data['until'] ?? null) {
                            $indicators[] = 'Until: ' . Carbon::parse($data['until'])->format('d/m/Y');
                        }
                        return $indicators;
                    }),
            ])
            ->recordActions([
                Action::make('download')
                    ->label('Download Log')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('primary')
                    ->action(function (DebugReport $record) {
                        if (!$record->log_file_path) {
                            Notification::make()
                                ->title('Log file not found')
                                ->danger()
                                ->send();
                            return;
                        }

                        $filepath = Storage::disk('debug_report')->path($record->log_file_path);

                        if (!file_exists($filepath)) {
                            Notification::make()
                                ->title('Log file not found')
                                ->danger()
                                ->send();
                            return;
                        }

                        return response()->download(
                            $filepath,
                            'debug_report_' . $record->id . '.txt'
                        );
                    }),

                Action::make('view_log')
                    ->label('View Log')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->slideOver()
                    ->modalWidth(Width::ExtraLarge)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->schema([
                        Section::make('Debug Log Contents')
                            ->schema([
                                TextEntry::make('log_content')
                                    ->label('')
                                    ->state(function (DebugReport $record) {
                                        if (!$record->log_file_path) {
                                            return '<div style="padding: 2rem; text-align: center;"><svg style="margin: 0 auto; height: 3rem; width: 3rem; color: #9ca3af;" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg><h3 style="margin-top: 0.5rem; font-size: 0.875rem; font-weight: 500; color: #111827;">No log file available</h3><p style="margin-top: 0.25rem; font-size: 0.875rem; color: #6b7280;">The log file could not be found or has been deleted.</p></div>';
                                        }

                                        $filepath = Storage::disk('debug_report')->path($record->log_file_path);

                                        if (!file_exists($filepath)) {
                                            return '<div style="padding: 2rem; text-align: center;"><svg style="margin: 0 auto; height: 3rem; width: 3rem; color: #9ca3af;" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg><h3 style="margin-top: 0.5rem; font-size: 0.875rem; font-weight: 500; color: #111827;">No log file available</h3><p style="margin-top: 0.25rem; font-size: 0.875rem; color: #6b7280;">The log file could not be found or has been deleted.</p></div>';
                                        }

                                        $logContents = file_get_contents($filepath);
                                        $escaped = htmlspecialchars($logContents, ENT_QUOTES, 'UTF-8');
                                        return '<div style="background-color: #1e1e1e; color: #4ade80; padding: 1rem; border-radius: 0.5rem; font-family: monospace; font-size: 0.875rem; overflow-x: auto; max-height: 32rem; overflow-y: auto;"><pre style="margin: 0; white-space: pre-wrap; word-break: break-all;">' . $escaped . '</pre></div>';
                                    })
                                    ->html()
                                    ->columnSpanFull(),
                            ]),
                    ]),

                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('mark_as_investigating')
                        ->label('Mark as Investigating')
                        ->icon('heroicon-o-magnifying-glass')
                        ->color('primary')
                        ->action(function ($records) {
                            $records->each->update(['status' => 'investigating']);
                            Notification::make()
                                ->title('Status updated')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('mark_as_resolved')
                        ->label('Mark as Resolved')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(function ($records) {
                            $records->each->update(['status' => 'resolved']);
                            Notification::make()
                                ->title('Status updated')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    DeleteBulkAction::make(),
                ]),
            ]);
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
            'index' => ListDebugReports::route('/'),
            'edit' => EditDebugReport::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool
    {
        // No create action - reports come from mobile app
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::where('status', 'pending')->count();
        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
