<?php

namespace App\Observers;

use App\Models\ItemPackagingUnit;
use App\Providers\DataSyncServiceProvider;

class ItemPackagingUnitObserver
{
    public function created(ItemPackagingUnit $unit): void
    {
        $this->dispatchForFilament($unit, 'created');
    }

    public function updated(ItemPackagingUnit $unit): void
    {
        $this->dispatchForFilament($unit, 'updated');
    }

    public function deleted(ItemPackagingUnit $unit): void
    {
        $this->dispatchForFilament($unit, 'deleted');
    }

    private function dispatchForFilament(ItemPackagingUnit $unit, string $event): void
    {
        if (app()->bound('request') && request()->route()?->named('filament.*')) {
            DataSyncServiceProvider::dispatchDataChangeEvent($unit, $event);
        }
    }
}
