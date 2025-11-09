<?php

namespace App\Filament\Customer\Resources\RoleGroups\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Customer\Resources\RoleGroups\RoleGroupResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListRoleGroups extends ListRecords
{
    protected static string $resource = RoleGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->icon('heroicon-o-plus'),
        ];
    }
}
