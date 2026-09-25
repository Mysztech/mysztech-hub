<?php

namespace App\Listeners;

use Filament\Actions\Imports\Events\ImportCompleted;
use Filament\Actions\Imports\Events\ImportStarted;

class UpdateImportProcessingStatus
{
    /**
     * Handle the ImportStarted event.
     */
    public function handleStarted(ImportStarted $event): void
    {
        $event->getImport()->update([
            'processing_status' => 'processing',
            'processed_at' => now(),
        ]);
    }

    /**
     * Handle the ImportCompleted event.
     */
    public function handleCompleted(ImportCompleted $event): void
    {
        // The batch's finally() callback can hand us a copy that predates the last chunk's counters.
        $import = $event->getImport()->refresh();

        // Every row failed -> the import as a whole failed.
        $status = $import->total_rows > 0 && $import->getFailedRowsCount() === $import->total_rows
            ? 'failed'
            : 'completed';

        $import->update([
            'processing_status' => $status,
        ]);
    }
}
