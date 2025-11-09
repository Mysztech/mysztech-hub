<?php

namespace App\Filament\Customer\Resources\Slideshows\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Customer\Resources\Slideshows\SlideshowResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSlideshows extends ListRecords
{
    protected static string $resource = SlideshowResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->icon('heroicon-o-plus'),
        ];
    } 
}
