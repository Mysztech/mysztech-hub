<?php

namespace App\Filament\Admin\Resources\AccessControls\Pages;

use App\Filament\Admin\Resources\AccessControls\AccessControlResource;
use Filament\Resources\Pages\ListRecords;

class ListAccessControls extends ListRecords
{
    protected static string $resource = AccessControlResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
