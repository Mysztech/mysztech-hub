<?php

namespace App\Filament\Admin\Resources\PendingChangeTraces\Pages;

use App\Filament\Admin\Resources\PendingChangeTraces\PendingChangeTraceResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListPendingChangeTraces extends ListRecords
{
    protected static string $resource = PendingChangeTraceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('repeated')
                ->label('Repeated records')
                ->icon('heroicon-o-arrow-path-rounded-square')
                ->url(PendingChangeTraceResource::getUrl('repeated')),

            Action::make('stale')
                ->label('Stale changes')
                ->icon('heroicon-o-clock')
                ->url(PendingChangeTraceResource::getUrl('stale')),

            PendingChangeTraceResource::deleteAllAction(PendingChangeTraceResource::getUrl('index')),
        ];
    }
}
