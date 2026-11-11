<?php

namespace App\Filament\Customer\Resources\ComboSets\Pages;

use App\Filament\Customer\Resources\ComboSets\ComboSetResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListComboSets extends ListRecords
{
    protected static string $resource = ComboSetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->icon('heroicon-o-plus'),
        ];
    }
}
