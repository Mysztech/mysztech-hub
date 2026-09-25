<?php

namespace App\Filament\Admin\Resources\PusherTriggerLogs\Pages;

use App\Filament\Admin\Resources\PusherTriggerLogs\PusherTriggerLogResource;
use App\Filament\Admin\Resources\PusherTriggerLogs\Widgets\PusherTriggerLogStatsOverview;
use App\Models\PusherTriggerLog;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListPusherTriggerLogs extends ListRecords
{
    protected static string $resource = PusherTriggerLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // No create action for read-only resource

            Action::make('deleteAll')
                ->label('Delete all')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->authorize(fn (): bool => static::getResource()::canDeleteAny())
                ->requiresConfirmation()
                ->modalHeading('Delete all pusher trigger logs?')
                ->modalDescription(fn (): string => sprintf(
                    'This permanently deletes all %s log(s), failed pushes included, not just the rows shown or matching the current filters. It cannot be undone.',
                    number_format(PusherTriggerLog::query()->count()),
                ))
                ->modalSubmitActionLabel('Delete all')
                ->action(function (): void {
                    $deleted = PusherTriggerLog::query()->delete();

                    Notification::make()
                        ->success()
                        ->title('Pusher trigger logs deleted')
                        ->body(number_format($deleted).' log(s) removed.')
                        ->send();

                    // The stats widgets above the table are separate components;
                    // reloading the page is the simple way to refresh them.
                    $this->redirect(static::getResource()::getUrl('index'));
                }),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            PusherTriggerLogStatsOverview::class,
        ];
    }
}
