<?php

namespace App\Filament\Customer\Resources\Categories\Pages;

use Filament\Actions\CreateAction;
use Filament\Support\Enums\Width;
use App\Filament\Customer\Resources\Categories\CategoryResource;
use Filament\Actions;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;

class ListCategories extends ListRecords
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->icon('heroicon-o-plus')
                ->closeModalByClickingAway(false)
                ->successNotificationTitle('Category created')
                ->modalWidth(Width::Medium)
                ->schema([
                    TextInput::make('name')->required()->label('Name')
                        ->placeholder('Ex: Main Dish'),
                    ColorPicker::make('color')
                        ->required()
                        ->default('#ccc'),
                ]),
        ];
    }
}
