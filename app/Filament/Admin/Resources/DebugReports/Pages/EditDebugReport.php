<?php

namespace App\Filament\Admin\Resources\DebugReports\Pages;

use App\Filament\Admin\Resources\DebugReports\DebugReportResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;

class EditDebugReport extends EditRecord
{
    protected static string $resource = DebugReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Debug report updated')
            ->body('The debug report has been updated successfully.');
    }
}
