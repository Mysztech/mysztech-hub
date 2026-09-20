<?php

namespace App\Console\Commands;

use App\Models\Outlet;
use App\Models\PosDevice;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * One-off: delete this command once it has been used.
 */
class DeactivateAllPosDevices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pos-devices:deactivate-all
                            {--company= : Only deactivate devices of this company ID}
                            {--dry-run : Only count the devices that would be deactivated}
                            {--force : Skip the confirmation prompt}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Set is_active to false on every POS device that is currently active';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $total = $this->activeDevices()->count();

        if ($total === 0) {
            $this->info('No active POS devices found.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->info("=== DRY RUN - {$total} active POS device(s) would be deactivated, nothing was changed ===");

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("Deactivate {$total} active POS device(s)?")) {
            $this->warn('Aborted.');

            return self::FAILURE;
        }

        $deactivated = 0;

        // Saved one model at a time (not a bulk update) so PosDeviceObserver::updated() clears the
        // staff's current shift and the change is broadcast through the data-sync pipeline.
        $this->activeDevices()->chunkById(100, function ($devices) use (&$deactivated): void {
            foreach ($devices as $device) {
                $device->is_active = false;
                $device->save();

                $deactivated++;
            }
        });

        $this->info("Deactivated {$deactivated} POS device(s).");

        return self::SUCCESS;
    }

    /**
     * Global scopes are skipped so the set can't be shrunk by an authenticated caller's scope.
     *
     * @return Builder<PosDevice>
     */
    private function activeDevices(): Builder
    {
        $query = PosDevice::query()->withoutGlobalScopes()->where('is_active', true);

        if ($this->option('company')) {
            $outletIds = Outlet::query()
                ->withoutGlobalScopes()
                ->where('company_id', $this->option('company'))
                ->select('id');

            $query->whereIn('outlet_id', $outletIds);
        }

        return $query;
    }
}
