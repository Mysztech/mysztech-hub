<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Model Scoping Configuration
    |--------------------------------------------------------------------------
    |
    | This configuration defines which models should be scoped and by which scopes.
    | Add or remove model class names and their associated scopes as needed.
    |
    */
    'scoped_models' => [
        // Admin panel scoped models
        \App\Models\Company::class => [
            \App\Models\Scopes\AdminCompanyScope::class,
        ],

        // Company scoped models
        \App\Models\AccessControl::class => [
            \App\Models\Scopes\CompanyScope::class,
        ],
        \App\Models\Staff::class => [
            \App\Models\Scopes\CompanyScope::class,
        ],
        \App\Models\RoleGroup::class => [
            \App\Models\Scopes\CompanyScope::class,
        ],
        \App\Models\Customer::class => [
            \App\Models\Scopes\CompanyScope::class,
        ],
        \App\Models\Report::class => [
            \App\Models\Scopes\CompanyScope::class,
        ],
        \App\Models\Outlet::class => [
            \App\Models\Scopes\CompanyScope::class,
        ],
        \App\Models\Category::class => [
            \App\Models\Scopes\CompanyScope::class,
        ],
        \App\Models\Feature::class => [
            \App\Models\Scopes\CompanyScope::class,
        ],
        \App\Models\CompanyFeature::class => [
            \App\Models\Scopes\CompanyScope::class,
        ],

        \App\Models\PrintingLog::class => [
            \App\Models\Scopes\CompanyScope::class,
        ],

        \App\Models\CashDrawerLog::class => [
            \App\Models\Scopes\CompanyScope::class,
        ],

        \App\Models\DeletedSaleItem::class => [
            \App\Models\Scopes\CompanyScope::class,
        ],

        \App\Models\PosDevice::class => [
            \App\Models\Scopes\CompanyScope::class,
        ],

        // Outlet scoped models
        \App\Models\Tax::class => [
            \App\Models\Scopes\OutletScope::class,
        ],
        \App\Models\TableSection::class => [
            \App\Models\Scopes\OutletScope::class,
        ],
        \App\Models\Table::class => [
            \App\Models\Scopes\OutletScope::class,
        ],
        \App\Models\Slideshow::class => [
            \App\Models\Scopes\OutletScope::class,
        ],
        \App\Models\Modifier::class => [
            \App\Models\Scopes\OutletScope::class,
        ],
        \App\Models\ReceiptSetting::class => [
            \App\Models\Scopes\OutletScope::class,
        ],
        \App\Models\PrinterSetting::class => [
            \App\Models\Scopes\OutletScope::class,
        ],
        \App\Models\PrintReceiptCache::class => [
            \App\Models\Scopes\OutletScope::class,
        ],
        \App\Models\PredefinedOrder::class => [
            \App\Models\Scopes\OutletScope::class,
        ],
        \App\Models\OnlineOrderingSetting::class => [
            \App\Models\Scopes\OutletScope::class,
        ],
        \App\Models\OnlineOrder::class => [
            \App\Models\Scopes\OutletScope::class,
        ],

         \App\Models\InventoryOutlet::class => [
            \App\Models\Scopes\OutletScope::class,
        ],

        \App\Models\PaymentType::class => [
            \App\Models\Scopes\OutletScope::class,
        ],
        \App\Models\Page::class => [
            \App\Models\Scopes\OutletScope::class,
        ],
        \App\Models\OutletVariant::class => [
            \App\Models\Scopes\OutletScope::class,
        ],
        \App\Models\OutletTax::class => [
            \App\Models\Scopes\OutletScope::class,
        ],
        \App\Models\OutletStaff::class => [
            \App\Models\Scopes\OutletScope::class,
        ],
        \App\Models\OutletRoleGroup::class => [
            \App\Models\Scopes\OutletScope::class,
        ],
        \App\Models\OutletPaymentType::class => [
            \App\Models\Scopes\OutletScope::class,
        ],
        \App\Models\Item::class => [
            \App\Models\Scopes\OutletScope::class,
        ],
        \App\Models\Supplier::class => [
            \App\Models\Scopes\OutletScope::class,
        ],
        \App\Models\Inventory::class => [
            \App\Models\Scopes\OutletScope::class,
        ],
        \App\Models\InventoryTransaction::class => [
            \App\Models\Scopes\OutletScope::class,
        ],
        \App\Models\Discount::class => [
            \App\Models\Scopes\OutletScope::class,
        ],
        \App\Models\Shift::class => [
            \App\Models\Scopes\OutletScope::class,
        ],
        \App\Models\OrderOption::class => [
            \App\Models\Scopes\OutletScope::class,
        ],
        \App\Models\Sale::class => [
            \App\Models\Scopes\OutletScope::class,
        ],

        // Models with multiple scopes
        \App\Models\CashManagement::class => [
            \App\Models\Scopes\ShiftScope::class,
        ],
        \App\Models\Timecard::class => [
            \App\Models\Scopes\OutletScope::class,
            \App\Models\Scopes\ShiftScope::class,
        ],
        \App\Models\Receipt::class => [
            \App\Models\Scopes\StaffScope::class,
            \App\Models\Scopes\OutletScope::class,
            // \App\Models\Scopes\ShiftScope::class,
        ],

    ],
];
