<?php

namespace App\Filament\Admin\Resources\AppVersions;

use Filament\Schemas\Schema;
use Carbon\Carbon;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\Width;
use Filament\Schemas\Components\Section;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Filament\Admin\Resources\AppVersions\Pages\ListAppVersions;
use App\Filament\Admin\Resources\AppVersions\Pages\CreateAppVersion;
use App\Filament\Admin\Resources\AppVersions\Pages\EditAppVersion;
use App\Models\AppVersion;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Builder;

class AppVersionResource extends Resource
{
    protected static ?string $model = AppVersion::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-text';

    protected static string | \UnitEnum | null $navigationGroup = 'Logs';

    protected static ?string $navigationLabel = 'App Versions';

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Version Information')
                    ->schema([
                        TextInput::make('version_number')
                            ->label('Version Number')
                            ->required()
                            ->maxLength(50)
                            ->placeholder('e.g., 1.0.0, 2.1.3')
                            ->helperText('Enter the version number in semantic versioning format'),

                        Textarea::make('description')
                            ->label('Description')
                            ->nullable()
                            ->rows(4)
                            ->placeholder('Describe the changes or features in this version')
                            ->columnSpanFull(),

                        TextInput::make('download_url')
                            ->label('Download URL')
                            ->nullable()
                            ->url()
                            ->maxLength(255)
                            ->placeholder('https://example.com/app-v1.0.0.apk')
                            ->helperText('Enter the URL where this app version can be downloaded')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Section::make('Validity Period')
                    ->schema([
                        DatePicker::make('valid_from')
                            ->label('Valid From')
                            ->required()
                            ->default(now())
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->helperText('The date when this version becomes active'),

                        DatePicker::make('valid_until')
                            ->label('Valid Until')
                            ->nullable()
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->after('valid_from')
                            ->helperText('Leave empty if this version has no expiration date'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('valid_from', 'desc')
            ->columns([
                TextColumn::make('version_number')
                    ->label('Version')
                    ->sortable()
                    ->searchable()
                    ->weight('bold'),

                TextColumn::make('description')
                    ->label('Description')
                    ->searchable()
                    ->limit(50)
                    ->tooltip(function (TextColumn $column): ?string {
                        $state = $column->getState();
                        if (strlen($state) > 50) {
                            return $state;
                        }
                        return null;
                    })
                    ->placeholder('No description'),

                TextColumn::make('download_url')
                    ->label('Download URL')
                    ->limit(40)
                    ->url(fn($record) => $record->download_url, shouldOpenInNewTab: true)
                    ->placeholder('No download URL')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('valid_from')
                    ->label('Valid From')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('valid_until')
                    ->label('Valid Until')
                    ->date('d/m/Y')
                    ->sortable()
                    ->placeholder('No expiration')
                    ->badge()
                    ->color(function ($record): string {
                        if (!$record->valid_until) {
                            return 'success'; // No expiration = always active
                        }

                        $now = now()->startOfDay();
                        $validUntil = Carbon::parse($record->valid_until)->startOfDay();

                        if ($validUntil->isPast()) {
                            return 'danger'; // Expired
                        }

                        // Calculate days from now until valid_until
                        $daysUntilExpiration = $now->diffInDays($validUntil, false);

                        if ($daysUntilExpiration <= 7 && $daysUntilExpiration >= 0) {
                            return 'warning'; // Expiring within 7 days
                        }

                        return 'success'; // Active
                    })
                    ->formatStateUsing(function ($state, $record): string {
                        if (!$state) {
                            return 'Active';
                        }

                        $now = now()->startOfDay();
                        $validUntil = Carbon::parse($state)->startOfDay();

                        if ($validUntil->isPast()) {
                            return 'Expired';
                        }

                        return $validUntil->format('d/m/Y');
                    }),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('d/m/Y h:i A')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('active')
                    ->label('Active Versions')
                    ->query(
                        fn(Builder $query): Builder => $query
                            ->where(function ($q) {
                                $q->whereNull('valid_until')
                                    ->orWhere('valid_until', '>=', now());
                            })
                            ->where('valid_from', '<=', now())
                    ),

                Filter::make('expired')
                    ->label('Expired Versions')
                    ->query(
                        fn(Builder $query): Builder => $query
                            ->whereNotNull('valid_until')
                            ->where('valid_until', '<', now())
                    ),

                Filter::make('valid_from')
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
                                fn(Builder $query, $date): Builder => $query->whereDate('valid_from', '>=', $date),
                            )
                            ->when(
                                $data['until'],
                                fn(Builder $query, $date): Builder => $query->whereDate('valid_from', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['from'] ?? null) {
                            $indicators[] = 'Valid from: ' . Carbon::parse($data['from'])->format('d/m/Y');
                        }
                        if ($data['until'] ?? null) {
                            $indicators[] = 'Valid until: ' . Carbon::parse($data['until'])->format('d/m/Y');
                        }
                        return $indicators;
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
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
            'index' => ListAppVersions::route('/'),
            'create' => CreateAppVersion::route('/create'),
            'edit' => EditAppVersion::route('/{record}/edit'),
        ];
    }
}
