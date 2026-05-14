<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Models to Track for Data Synchronization
    |--------------------------------------------------------------------------
    |
    | This configuration defines which models should be tracked for real-time
    | synchronization with POS devices. Add or remove model class names as needed.
    |
    */
    'tracked_models' => [
        // Regular Models
        \App\Models\AppVersion::class,
        // \App\Models\CashDrawerLog::class,
        \App\Models\CashManagement::class,
        \App\Models\Category::class,
        // \App\Models\Company::class,
        // \App\Models\Contact::class,
        \App\Models\Customer::class,
        // \App\Models\DeletedSaleItem::class,
        \App\Models\DepartmentPrinter::class,
        \App\Models\Discount::class,
        // \App\Models\ErrorLog::class,
        \App\Models\Feature::class,
        \App\Models\Inventory::class,
        \App\Models\InventoryTransaction::class,
        \App\Models\Item::class,
        \App\Models\ItemRepresentation::class,
        \App\Models\Modifier::class,
        \App\Models\ModifierOption::class,
        \App\Models\OrderOption::class,
        \App\Models\Outlet::class,
        \App\Models\Page::class,
        \App\Models\PageItem::class,
        \App\Models\PaymentType::class,
        \App\Models\PosDevice::class,
        \App\Models\PredefinedOrder::class,
        \App\Models\PrinterSetting::class,
        // \App\Models\PrintingLog::class,
        \App\Models\PrintReceiptCache::class,
        \App\Models\Receipt::class,
        \App\Models\ReceiptItem::class,
        \App\Models\ReceiptSetting::class,
        // \App\Models\RoleGroup::class,
        \App\Models\Sale::class,
        \App\Models\SaleItem::class,
        \App\Models\SaleItemTax::class,
        \App\Models\SaleModifier::class,
        \App\Models\SaleModifierOption::class,
        \App\Models\SaleVariant::class,
        \App\Models\SaleVariantOption::class,
        \App\Models\Shift::class,
        \App\Models\Slideshow::class,
        \App\Models\Staff::class,
        \App\Models\Supplier::class,
        \App\Models\Table::class,
        \App\Models\TableSection::class,
        \App\Models\Tax::class,
        // \App\Models\TaxSummary::class,
        \App\Models\Timecard::class,
        \App\Models\User::class,
        \App\Models\Variant::class,
        \App\Models\VariantOption::class,

        // Pivot Models
        \App\Models\CategoryDiscount::class,
        // \App\Models\CategoryModifier::class,
        \App\Models\CategoryTax::class,
        \App\Models\CompanyFeature::class,
        \App\Models\DiscountItem::class,
        \App\Models\DiscountOutlet::class,
        \App\Models\DiscountSaleItem::class,
        \App\Models\InventoryOutlet::class,
        \App\Models\ItemModifier::class,
        // \App\Models\ItemOutlet::class,
        \App\Models\ItemTax::class,
        // \App\Models\ModifierOutlet::class,
        \App\Models\OrderOptionTax::class,
        \App\Models\OutletPaymentType::class,
        // \App\Models\OutletRoleGroup::class,
        // \App\Models\OutletStaff::class,
        // \App\Models\OutletSupplier::class,
        \App\Models\OutletTax::class,
        // \App\Models\OutletVariant::class,
        \App\Models\AccessControl::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Sync Channels Configuration
    |--------------------------------------------------------------------------
    |
    | Configure how data synchronization channels should be structured
    |
    */
    'channel_prefix' => 'shift-',

    /*
    |--------------------------------------------------------------------------
    | Resource Mapping
    |--------------------------------------------------------------------------
    |
    | Custom mapping for models that need specific resource classes
    | instead of the default convention (App\Http\Resources\v1\{ModelName}Resource)
    |
    */
    'resource_mapping' => [
        // Example: \App\Models\User::class => \App\Http\Resources\v1\CustomUserResource::class,
        // \App\Models\PrinterSetting::class => \App\Http\Resources\v1\PrinterSettingResource::class,
    ],
];
