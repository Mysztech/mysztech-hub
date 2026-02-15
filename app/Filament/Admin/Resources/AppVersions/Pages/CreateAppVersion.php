<?php

namespace App\Filament\Admin\Resources\AppVersions\Pages;

use App\Filament\Admin\Resources\AppVersions\AppVersionResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateAppVersion extends CreateRecord
{
    protected static string $resource = AppVersionResource::class;
}
