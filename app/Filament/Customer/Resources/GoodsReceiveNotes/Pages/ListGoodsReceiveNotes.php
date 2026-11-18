<?php

namespace App\Filament\Customer\Resources\GoodsReceiveNotes\Pages;

use App\Filament\Customer\Resources\GoodsReceiveNotes\GoodsReceiveNoteResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGoodsReceiveNotes extends ListRecords
{
    protected static string $resource = GoodsReceiveNoteResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
