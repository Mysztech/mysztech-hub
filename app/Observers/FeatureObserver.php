<?php

namespace App\Observers;

use App\Models\Company;
use App\Models\Feature;

class FeatureObserver
{
    /**
     * Handle the Feature "created" event.
     */
    public function created(Feature $feature): void
    {
        // $feature->companies()->attach(Company::get()->pluck('id')->toArray());
    }

    /**
     * Handle the Feature "deleting" event.
     * Detach all relationships before the feature is deleted.
     */
    public function deleting(Feature $feature): void
    {
        // Detach companies relationship
        $feature->companies()->detach();
    }
}
