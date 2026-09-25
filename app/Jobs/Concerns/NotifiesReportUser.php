<?php

namespace App\Jobs\Concerns;

use App\Models\Report;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Throwable;

trait NotifiesReportUser
{
    /**
     * Tell the user in the panel. A notification that cannot be sent must not fail the report.
     */
    private function notifyReportUser(Report $report, string $title, string $body, bool $success): void
    {
        try {
            $notification = Notification::make()
                ->title($title)
                ->body($body)
                ->actions([
                    Action::make('view')
                        ->label('Open Reports')
                        ->url(route('filament.customer.resources.reports.index'))
                        ->markAsRead(),
                ]);

            ($success ? $notification->success() : $notification->danger())->sendToDatabase($report->user);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
