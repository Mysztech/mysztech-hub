<?php

namespace App\Filament\Admin\Resources\DeletedOutlets\Pages;

use App\Filament\Admin\Resources\DeletedOutlets\DeletedOutletResource;
use Filament\Resources\Pages\ListRecords;

class ListDeletedOutlets extends ListRecords
{
    protected static string $resource = DeletedOutletResource::class;
}
