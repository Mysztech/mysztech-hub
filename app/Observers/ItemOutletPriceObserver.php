<?php

namespace App\Observers;

use App\Models\ItemOutletPrice;
use App\Providers\DataSyncServiceProvider;

class ItemOutletPriceObserver
{
    public function created(ItemOutletPrice $price): void
    {
        $this->dispatchForFilament($price, 'created');
    }

    public function updated(ItemOutletPrice $price): void
    {
        $this->dispatchForFilament($price, 'updated');
    }

    public function deleted(ItemOutletPrice $price): void
    {
        $this->dispatchForFilament($price, 'deleted');
    }

    private function dispatchForFilament(ItemOutletPrice $price, string $event): void
    {
        if (! app()->bound('request')) {
            return;
        }

        $route = request()->route();

        if ($route && $route->named('filament.*')) {
            DataSyncServiceProvider::dispatchDataChangeEvent($price, $event);
        }
    }
}
