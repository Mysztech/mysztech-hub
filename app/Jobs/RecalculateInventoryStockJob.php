<?php

namespace App\Jobs;

use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Throwable;

class RecalculateInventoryStockJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    public int $timeout = 1800;

    public function __construct(protected string $userId) {}

    public function handle(): void
    {
        $user = User::find($this->userId);

        if (! $user) {
            return;
        }

        // Recalculation relies on Inventory/InventoryTransaction's OutletScope, which
        // resolves the current staff's outlets from the authenticated web-guard user.
        // Queue workers have no session, so the user must be set on the guard manually.
        Auth::guard('web')->setUser($user);

        Artisan::call('inventory:recalculate-quantities', [
            '--fix-transactions' => true,
            '--limit' => 500,
        ]);

        Notification::make()
            ->title('Stock recalculation complete')
            ->body('Inventory quantities have been recalculated from transaction history.')
            ->success()
            ->sendToDatabase($user);
    }

    public function failed(Throwable $exception): void
    {
        report($exception);

        $user = User::find($this->userId);

        if (! $user) {
            return;
        }

        Notification::make()
            ->title('Stock recalculation failed')
            ->body($exception->getMessage())
            ->danger()
            ->sendToDatabase($user);
    }
}
