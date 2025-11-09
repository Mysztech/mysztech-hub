<?php

namespace App\Filament\Customer\Resources\Staff\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Customer\Resources\Staff\StaffResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListStaff extends ListRecords
{
    protected static string $resource = StaffResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->icon('heroicon-o-plus'),
        ];
    }

    protected function getTableQuery(): ?Builder
    {
        return static::getResource()::getEloquentQuery()->where('company_id', auth()->user()->staff->company_id);
    }
}
