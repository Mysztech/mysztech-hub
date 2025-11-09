<?php

namespace App\Filament\Customer\Resources\DepartmentPrinters\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Customer\Resources\DepartmentPrinters\DepartmentPrinterResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListDepartmentPrinters extends ListRecords
{
    protected static string $resource = DepartmentPrinterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->icon('heroicon-o-plus'),
        ];
    }

    protected function getTableQuery(): ?Builder
    {
        $staff = auth()->user()->staff()->withoutGlobalScopes()->first();
        return static::getResource()::getEloquentQuery()->where('company_id', $staff?->company_id);
    }
}
