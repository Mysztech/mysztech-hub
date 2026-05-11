<?php

namespace App\Filament\Admin\Resources\AccessControls;

use App\Filament\Admin\Resources\AccessControls\Pages\EditAccessControl;
use App\Filament\Admin\Resources\AccessControls\Pages\ListAccessControls;
use App\Models\AccessControl;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class AccessControlResource extends Resource
{
    protected static ?string $model = AccessControl::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    protected static string|\UnitEnum|null $navigationGroup = 'Company Management';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Access Control';

    protected static ?string $pluralModelLabel = 'Access Controls';

    protected static ?string $slug = 'access-controls';

    protected static bool $shouldRegisterNavigation = false;

    // public static function canAccess(): bool
    // {
    //     return Auth::user()?->can('view_any_access_control') ?? false;
    // }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        // If user has global_access permission, return all access controls
        if (Auth::user()?->hasDirectPermission('global_access')) {
            return $query;
        }

        // Otherwise, only show access controls for companies registered by the logged in user
        return $query->whereHas('company', function (Builder $q) {
            $q->where('registered_by', Auth::id());
        });
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Company')
                    ->schema([
                        Select::make('company_id')
                            ->relationship('company', 'name')
                            ->required()
                            ->native(false)
                            ->searchable()
                            ->preload()
                            ->disabled(fn (string $operation): bool => $operation === 'edit'),
                    ]),

                Section::make('Access Control Settings')
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Active')
                            ->helperText('Enable to enforce access control expiry')
                            ->default(false)
                            ->live(),

                        TextInput::make('duration')
                            ->label('Duration (days)')
                            ->numeric()
                            ->minValue(1)
                            ->placeholder('Ex: 30')
                            ->visible(fn ($get) => $get('is_active'))
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, $state, $get) {
                                $startDate = $get('start_date');
                                if ($state && $startDate) {
                                    $set('end_date', Carbon::parse($startDate)->addDays((int) $state)->format('Y-m-d'));
                                }
                            }),

                        Grid::make(2)
                            ->schema([
                                DatePicker::make('start_date')
                                    ->label('Start Date')
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(function (Set $set, $state, $get) {
                                        $duration = $get('duration');
                                        if ($state && $duration) {
                                            $set('end_date', Carbon::parse($state)->addDays((int) $duration)->format('Y-m-d'));
                                        }
                                    }),

                                DatePicker::make('end_date')
                                    ->label('End Date')
                                    ->native(false)
                                    ->disabled()
                                    ->dehydrated(),
                            ])
                            ->visible(fn ($get) => $get('is_active')),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('company.name')
                    ->label('Company')
                    ->sortable()
                    ->searchable(),

                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),

                TextColumn::make('duration')
                    ->label('Duration')
                    ->suffix(' days')
                    ->placeholder('N/A')
                    ->sortable(),

                TextColumn::make('start_date')
                    ->label('Start Date')
                    ->date('d M Y')
                    ->placeholder('N/A')
                    ->sortable(),

                TextColumn::make('end_date')
                    ->label('End Date')
                    ->date('d M Y')
                    ->placeholder('N/A')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->date('d M Y')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('is_active')
                    ->label('Status')
                    ->options([
                        '1' => 'Active',
                        '0' => 'Inactive',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAccessControls::route('/'),
            'edit' => EditAccessControl::route('/{record}/edit'),
        ];
    }

    public static function getRelations(): array
    {
        return [];
    }
}
