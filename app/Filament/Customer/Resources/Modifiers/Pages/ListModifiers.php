<?php

namespace App\Filament\Customer\Resources\Modifiers\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Customer\Resources\Modifiers\ModifierResource;
use App\Models\Outlet;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

class ListModifiers extends ListRecords
{
    protected static string $resource = ModifierResource::class;


    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->icon('heroicon-o-plus'),
        ];
    }
}
