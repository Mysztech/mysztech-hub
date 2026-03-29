<?php

namespace App\Filament\Admin\Resources\DebugReports\Pages;

use App\Filament\Admin\Resources\DebugReports\DebugReportResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListDebugReports extends ListRecords
{
    protected static string $resource = DebugReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // No create action - reports come from mobile app
        ];
    }

    public function getTitle(): string
    {
        return 'Debug Reports';
    }
}
