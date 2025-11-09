<?php

namespace App\Observers;

use App\Models\Company;
use App\Models\Feature;

class CompanyObserver
{
    /**
     * Handle the Company "created" event.
     */
    public function created(Company $company): void
    {
        //attach features to company
        $featureIds = Feature::pluck('id')->toArray();
        $company->features()->sync($featureIds);
    }
}
