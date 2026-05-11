<?php

namespace App\Filament\Admin\Resources\Companies\Pages;

use App\Filament\Admin\Resources\Companies\CompanyResource;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Contracts\Support\Htmlable;

class EditCompany extends EditRecord
{
    protected static string $resource = CompanyResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        // Auto-create access control record if it doesn't exist
        if (!$this->record->accessControl) {
            $this->record->accessControl()->create([
                'is_active' => false,
            ]);
            $this->record->refresh();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('accessControl')
                ->label('Access Control')
                ->icon('heroicon-o-shield-check')
                ->fillForm(fn (): array => $this->record->accessControl?->toArray() ?? [])
                ->form([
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
                                        ->placeholder('dd/mm/yyyy')
                                        ->native(false)
                                        ->disabled()
                                        ->dehydrated(),
                                ])
                                ->visible(fn ($get) => $get('is_active')),
                        ]),
                ])
                ->action(function (array $data): void {
                    $this->record->accessControl()->update($data);
                }),

            DeleteAction::make()
                ->icon('heroicon-o-trash'),
        ];
    }

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getTitle(): string | Htmlable
    {
        $text = 'Edit ' . $this->record->name;
        return $text;
    }
}
