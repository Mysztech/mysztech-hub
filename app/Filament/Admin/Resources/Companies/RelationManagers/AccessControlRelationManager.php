<?php

namespace App\Filament\Admin\Resources\Companies\RelationManagers;

use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class AccessControlRelationManager extends RelationManager
{
    protected static string $relationship = 'accessControl';

    protected static ?string $title = 'Access Control';

    public function mount(): void
    {
        parent::mount();

        // Auto-create access control record if it doesn't exist
        $owner = $this->getOwnerRecord();
        if (!$owner->accessControl) {
            $owner->accessControl()->create([
                'is_active' => false,
            ]);
            $owner->refresh();
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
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
                                    ->placeholder('dd/mm/yyyy')
                                    ->afterStateUpdated(function (Set $set, $state, $get) {
                                        $duration = $get('duration');
                                        if ($state && $duration) {
                                            $set('end_date', Carbon::parse($state)->addDays((int) $duration)->format('Y-m-d'));
                                        }
                                    }),

                                DatePicker::make('end_date')
                                    ->label('End Date')
                                    ->native(false)
                                    ->placeholder('dd/mm/yyyy')
                                    ->disabled()
                                    ->dehydrated(),
                            ])
                            ->visible(fn ($get) => $get('is_active')),
                    ]),
            ]);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        IconEntry::make('is_active')
                            ->label('Active')
                            ->boolean(),

                        TextEntry::make('duration')
                            ->label('Duration')
                            ->suffix(' days')
                            ->placeholder('N/A'),

                        TextEntry::make('start_date')
                            ->label('Start Date')
                            ->date('d M Y')
                            ->placeholder('N/A'),

                        TextEntry::make('end_date')
                            ->label('End Date')
                            ->date('d M Y')
                            ->placeholder('N/A'),

                        TextEntry::make('created_at')
                            ->label('Created')
                            ->date('d M Y'),
                    ])
                    ->columns(5),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->paginated(false)
            ->columns([])
            ->headerActions([
                Action::make('edit')
                    ->label('Edit Access Control')
                    ->icon('heroicon-o-pencil-square')
                    ->fillForm(fn (): array => $this->getOwnerRecord()->accessControl?->toArray() ?? [])
                    ->form(fn (Schema $schema) => $this->form($schema)->getComponents())
                    ->action(function (array $data): void {
                        $this->getOwnerRecord()->accessControl()->update($data);
                    }),
            ]);
    }

    public static function canViewForRecord($ownerRecord, string $pageClass): bool
    {
        return true;
    }
}
