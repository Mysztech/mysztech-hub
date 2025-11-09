<?php

namespace App\Filament\Customer\Resources\Features\Pages;

use App\Filament\Customer\Resources\Features\FeatureResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListFeatures extends ListRecords
{
    protected static string $resource = FeatureResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
