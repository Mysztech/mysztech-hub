<?php

namespace App\Providers;

use App\Models\Staff;
use App\Models\Category;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Feature;
use App\Models\Item;
use App\Models\ItemRepresentation;
use App\Models\Outlet;
use App\Models\RoleGroup;
use App\Observers\StaffObserver;
use App\Observers\CategoryObserver;
use App\Observers\CompanyObserver;
use App\Observers\CustomerObserver;
use App\Observers\FeatureObserver;
use App\Observers\ItemObserver;
use App\Observers\ItemRepresentationObserver;
use App\Observers\OutletObserver;
use App\Observers\RoleGroupObserver;
use Illuminate\Support\ServiceProvider;

class ObserverServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        Category::observe(CategoryObserver::class);
        Company::observe(CompanyObserver::class);
        Customer::observe(CustomerObserver::class);
        Feature::observe(FeatureObserver::class);
        Item::observe(ItemObserver::class);
        ItemRepresentation::observe(ItemRepresentationObserver::class);
        Outlet::observe(OutletObserver::class);
        RoleGroup::observe(RoleGroupObserver::class);
        Staff::observe(StaffObserver::class);
    }
}
