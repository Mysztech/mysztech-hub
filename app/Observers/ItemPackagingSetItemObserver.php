<?php

namespace App\Observers;

use App\Models\ItemPackagingSetItem;
use App\Providers\DataSyncServiceProvider;

class ItemPackagingSetItemObserver
{
    public function created(ItemPackagingSetItem $choice): void
    {
        $this->dispatchForFilament($choice, 'created');
    }

    public function updated(ItemPackagingSetItem $choice): void
    {
        $this->dispatchForFilament($choice, 'updated');
    }

    public function deleted(ItemPackagingSetItem $choice): void
    {
        $this->dispatchForFilament($choice, 'deleted');
    }

    private function dispatchForFilament(ItemPackagingSetItem $choice, string $event): void
    {
        if (app()->bound('request') && request()->route()?->named('filament.*')) {
            DataSyncServiceProvider::dispatchDataChangeEvent($choice, $event);
        }
    }
}
