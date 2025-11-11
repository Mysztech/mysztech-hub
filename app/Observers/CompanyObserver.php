<?php

namespace App\Observers;

use App\Models\Company;
use App\Models\Feature;

class CompanyObserver
{
    /**
     * Handle the Company "created" event.
     */<?php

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

    /**
     * Handle the Company "deleting" event.
     * Delete all related relationships before the company is deleted.
     */
    public function deleting(Company $company): void
    {
        // Delete all outlets
        $company->outlets()->delete();

        // Delete all staff members
        $company->staffs()->delete();

        // Delete all categories
        $company->categories()->delete();

        // Delete all role groups
        $company->roleGroups()->delete();

        // Delete all department printers
        $company->departmentPrinters()->delete();

        // Delete all printing logs
        $company->printingLogs()->delete();

        // Delete all deleted sale items
        $company->deletedSaleItems()->delete();

        // Detach many-to-many relationships
        $company->features()->detach();
    }
}
    public function created(Company $company): void
    {
        //attach features to company
        $featureIds = Feature::pluck('id')->toArray();
        $company->features()->sync($featureIds);
    }
}
