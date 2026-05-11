<?php

namespace App\Filament\Admin\Resources\AccessControls\Pages;

use App\Filament\Admin\Resources\AccessControls\AccessControlResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditAccessControl extends EditRecord
{
    protected static string $resource = AccessControlResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getTitle(): string|Htmlable
    {
        return 'Edit Access Control - ' . $this->record->company->name;
    }
}
