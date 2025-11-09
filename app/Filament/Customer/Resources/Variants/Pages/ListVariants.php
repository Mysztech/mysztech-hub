<?php

namespace App\Filament\Customer\Resources\Variants\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Customer\Resources\Variants\VariantResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListVariants extends ListRecords
{
    protected static string $resource = VariantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->icon('heroicon-o-plus'),
        ];
    }
}
