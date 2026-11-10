<?php

namespace App\Observers;

use App\Models\ItemPackagingSet;
use App\Providers\DataSyncServiceProvider;

class ItemPackagingSetObserver
{
    public function created(ItemPackagingSet $set): void
    {
        $this->dispatchForFilament($set, 'created');
    }

    public function updated(ItemPackagingSet $set): void
    {
        $this->dispatchForFilament($set, 'updated');
    }

    public function deleted(ItemPackagingSet $set): void
    {
        $this->dispatchForFilament($set, 'deleted');
    }

    private function dispatchForFilament(ItemPackagingSet $set, string $event): void
    {
        if (app()->bound('request') && request()->route()?->named('filament.*')) {
            DataSyncServiceProvider::dispatchDataChangeEvent($set, $event);
        }
    }
}
