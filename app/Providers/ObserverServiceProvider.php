<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\Feature;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\Item;
use App\Models\ItemRepresentation;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Modifier;
use App\Models\OrderOption;
use App\Models\Outlet;
use App\Models\PaymentType;
use App\Models\PosDevice;
use App\Models\Receipt;
use App\Models\RoleGroup;
use App\Models\Shift;
use App\Models\Staff;
use App\Models\Supplier;
use App\Models\Tax;
use App\Models\Variant;
use App\Observers\CategoryObserver;
use App\Observers\CompanyObserver;
use App\Observers\CustomerObserver;
use App\Observers\DiscountObserver;
use App\Observers\FeatureObserver;
use App\Observers\InventoryObserver;
use App\Observers\InventoryTransactionObserver;
use App\Observers\ItemObserver;
use App\Observers\ItemRepresentationObserver;
use App\Observers\KitchenSaleItemObserver;
use App\Observers\KitchenSaleObserver;
use App\Observers\ModifierObserver;
use App\Observers\OrderOptionObserver;
use App\Observers\OutletObserver;
use App\Observers\PaymentTypeObserver;
use App\Observers\PosDeviceObserver;
use App\Observers\ReceiptWebhookObserver;
use App\Observers\RoleGroupObserver;
use App\Observers\ShiftObserver;
use App\Observers\StaffObserver;
use App\Observers\SupplierObserver;
use App\Observers\TaxObserver;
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
        Inventory::observe(InventoryObserver::class);
        Item::observe(ItemObserver::class);
        ItemRepresentation::observe(ItemRepresentationObserver::class);
        Modifier::observe(ModifierObserver::class);
        OrderOption::observe(OrderOptionObserver::class);
        Outlet::observe(OutletObserver::class);
        PaymentType::observe(PaymentTypeObserver::class);
        RoleGroup::observe(RoleGroupObserver::class);
        Staff::observe(StaffObserver::class);
        Supplier::observe(SupplierObserver::class);
        Tax::observe(TaxObserver::class);
        Variant::observe(VariantObserver::class);
        PosDevice::observe(PosDeviceObserver::class);
        InventoryTransaction::observe(InventoryTransactionObserver::class);
        Receipt::observe(ReceiptWebhookObserver::class);
        Shift::observe(ShiftObserver::class);
        // KDS has its own ticket stream; these observers do not alter POS sales or printer state.
        Sale::observe(KitchenSaleObserver::class);
        SaleItem::observe(KitchenSaleItemObserver::class);
    }
}
