<?php

namespace App\Filament\Customer\Resources\Reports\Pages;

use App\Filament\Customer\Resources\Reports\ReportResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListReports extends ListRecords
{
    protected static string $resource = ReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh')
                ->label('Refresh')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->action(fn () => $this->resetTable()),
        ];
    }
}
