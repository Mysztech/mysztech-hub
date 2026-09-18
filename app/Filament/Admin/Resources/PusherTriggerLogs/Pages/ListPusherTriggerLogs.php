<?php

namespace App\Filament\Admin\Resources\PusherTriggerLogs\Pages;

use App\Filament\Admin\Resources\PusherTriggerLogs\PusherTriggerLogResource;
use App\Filament\Admin\Resources\PusherTriggerLogs\Widgets\PusherTriggerLogStatsOverview;
use Filament\Resources\Pages\ListRecords;

class ListPusherTriggerLogs extends ListRecords
{
    protected static string $resource = PusherTriggerLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // No create action for read-only resource
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            PusherTriggerLogStatsOverview::class,
        ];
    }
}
