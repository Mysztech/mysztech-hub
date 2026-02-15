<?php

namespace App\Filament\Admin\Resources\AppVersions\Pages;

use App\Filament\Admin\Resources\AppVersions\AppVersionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListAppVersions extends ListRecords
{
    protected static string $resource = AppVersionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
