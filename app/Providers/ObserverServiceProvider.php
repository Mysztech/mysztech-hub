<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\Feature;
use App\Models\InventoryTransaction;
use App\Models\Item;
use App\Models\ItemRepresentation;
use App\Models\Modifier;
use App\Models\Outlet;
use App\Models\PosDevice;
use App\Models\RoleGroup;
use App\Models\Staff;
use App\Models\Variant;
use App\Observers\CategoryObserver;
use App\Observers\CompanyObserver;
use App\Observers\CustomerObserver;
use App\Observers\DiscountObserver;
use App\Observers\FeatureObserver;
use App\Observers\InventoryTransactionObserver;
use App\Observers\ItemObserver;
use App\Observers\ItemRepresentationObserver;
use App\Observers\ModifierObserver;
use App\Observers\OutletObserver;
use App\Observers\PosDeviceObserver;
use App\Observers\RoleGroupObserver;
use App\Observers\StaffObserver;
use App\Observers\VariantObserver;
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
        Discount::observe(DiscountObserver::class);
        Feature::observe(FeatureObserver::class);
        Item::observe(ItemObserver::class);
        ItemRepresentation::observe(ItemRepresentationObserver::class);
        Modifier::observe(ModifierObserver::class);
        Outlet::observe(OutletObserver::class);
        RoleGroup::observe(RoleGroupObserver::class);
        Staff::observe(StaffObserver::class);
        Variant::observe(VariantObserver::class);
        PosDevice::observe(PosDeviceObserver::class);
        InventoryTransaction::observe(InventoryTransactionObserver::class);
    }
}
