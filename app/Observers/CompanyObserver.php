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

    /**
     * Handle the Company "deleting" event.
     * Delete all related relationships before the company is deleted.
     */
    public function deleting(Company $company): void
    {
        // Delete all cash drawer logs
        $company->cashDrawerLogs()->withoutGlobalScopes()->delete();
       
        // Delete all staff members
        $company->staffs()->withoutGlobalScopes()->delete();

        // Delete all categories
        $company->categories()->withoutGlobalScopes()->delete();

        // Delete all role groups
        $company->roleGroups()->withoutGlobalScopes()->delete();

        // Delete all department printers
        $company->departmentPrinters()->withoutGlobalScopes()->delete();

        // Delete all printing logs
        $company->printingLogs()->withoutGlobalScopes()->delete();

        // Delete all deleted sale items
        $company->deletedSaleItems()->withoutGlobalScopes()->delete();

        // Detach many-to-many relationships
        $company->features()->detach();

        // Delete all outlets (has observer with cascading deletes)
        foreach ($company->outlets()->withoutGlobalScopes()->get() as $outlet) {
            $outlet->delete();
        }

    }
}
