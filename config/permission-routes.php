<?php

use App\Enums\PermissionEnum;

return [
    /*
    |--------------------------------------------------------------------------
    | Permission to Route Mapping
    |--------------------------------------------------------------------------
    |
    | This array maps permissions to their accessible routes in the customer panel.
    | Used by the Observer, Middleware, and other components for authorization.
    |
    */

    'permission_routes' => [
        PermissionEnum::ViewSalesReport()->value => [
            'filament.customer.pages.sales-summary',
            'filament.customer.pages.sales-by-category',
            'filament.customer.pages.sales-by-item',
            'filament.customer.pages.sales-by-variant',
            'filament.customer.pages.sales-by-modifier',
            'filament.customer.pages.sales-by-payment-type',
            'filament.customer.pages.sales-by-staff',
            'filament.customer.pages.sales-by-outlet',
            'filament.customer.pages.sales-by-tax',
            'filament.customer.pages.receipts',
            'filament.customer.pages.shifts',
            'filament.customer.resources.reports.index',
        ],
        PermissionEnum::ManageItem()->value => [
            'filament.customer.resources.items.index',
            'filament.customer.resources.items.create',
            'filament.customer.resources.items.edit',
            'filament.customer.resources.combo-sets.index',
            'filament.customer.resources.combo-sets.create',
            'filament.customer.resources.combo-sets.edit',
            'filament.customer.resources.categories.index',
            'filament.customer.resources.categories.create',
            'filament.customer.resources.categories.edit',
            'filament.customer.resources.variants.index',
            'filament.customer.resources.variants.create',
            'filament.customer.resources.variants.edit',
            'filament.customer.resources.modifiers.index',
            'filament.customer.resources.modifiers.create',
            'filament.customer.resources.modifiers.edit',
            'filament.customer.resources.discounts.index',
            'filament.customer.resources.discounts.create',
            'filament.customer.resources.discounts.edit',
        ],
        PermissionEnum::ManageEmployee()->value => [
            'filament.customer.resources.staff.index',
            'filament.customer.resources.staff.create',
            'filament.customer.resources.staff.edit',
            'filament.customer.resources.timecards.index',
        ],
        PermissionEnum::ManageCustomer()->value => [
            'filament.customer.resources.customers.index',
            'filament.customer.resources.customers.create',
            'filament.customer.resources.customers.edit',
        ],
        PermissionEnum::ManageInventory()->value => [
            'filament.customer.resources.inventories.index',
            'filament.customer.resources.inventory-transactions.index',
            'filament.customer.resources.suppliers.index',
            'filament.customer.resources.suppliers.create',
            'filament.customer.resources.suppliers.edit',
            'filament.customer.resources.purchase-orders.index',
            'filament.customer.resources.purchase-orders.create',
            'filament.customer.resources.purchase-orders.edit',
            'filament.customer.resources.goods-receive-notes.index',
            'filament.customer.resources.goods-receive-notes.create',
            'filament.customer.resources.goods-receive-notes.view',
        ],
        PermissionEnum::EditGeneralSettings()->value => [
            'filament.customer.resources.outlets.index',
            'filament.customer.resources.outlets.create',
            'filament.customer.resources.outlets.edit',
            'filament.customer.resources.pos-devices.index',
            'filament.customer.resources.receipt-settings.index',
            'filament.customer.resources.printer-settings.index',
            'filament.customer.resources.printer-settings.create',
            'filament.customer.resources.printer-settings.edit',
            'filament.customer.resources.imports.index',
            'filament.customer.resources.imports.view',
            'filament.customer.resources.deleted-items-in-open-orders.index',
            'filament.customer.resources.cash-drawer-logs.index',
            'filament.customer.resources.features.index',
            'filament.customer.resources.open-orders.index',
            'filament.customer.resources.open-orders.list',
        ],

        PermissionEnum::ManageDepartmentPrinter()->value => [
            'filament.customer.resources.department-printers.index',
            'filament.customer.resources.department-printers.create',
            'filament.customer.resources.department-printers.edit',
            'filament.customer.resources.printer-settings.index',
            'filament.customer.resources.printer-settings.create',
            'filament.customer.resources.printer-settings.edit',
        ],
        PermissionEnum::ManageOrderOption()->value => [
            'filament.customer.resources.order-options.index',
            'filament.customer.resources.order-options.list',
            'filament.customer.resources.modifiers.index',
            'filament.customer.resources.modifiers.create',
            'filament.customer.resources.modifiers.edit',
        ],
        PermissionEnum::ManagePaymentType()->value => [
            'filament.customer.resources.payment-types.index',
            'filament.customer.resources.payment-types.create',
            'filament.customer.resources.payment-types.edit',
        ],
        PermissionEnum::ManagePOSDevice()->value => [
            'filament.customer.resources.slideshows.index',
            'filament.customer.resources.slideshows.create',
            'filament.customer.resources.slideshows.edit',
            'filament.customer.resources.pos-devices.index',
        ],
        PermissionEnum::ManageTax()->value => [
            'filament.customer.resources.taxes.index',
            'filament.customer.resources.taxes.create',
            'filament.customer.resources.taxes.edit',
        ],
        PermissionEnum::AccessBackOffice()->value => [
            'filament.customer.pages.dashboard',
            'filament.customer.resources.items.index',
            'filament.customer.resources.items.create',
            'filament.customer.resources.items.edit',
            'filament.customer.resources.customers.index',
            'filament.customer.resources.customers.create',
            'filament.customer.resources.customers.edit',
            'filament.customer.resources.payment-types.index',
            'filament.customer.resources.payment-types.create',
            'filament.customer.resources.payment-types.edit',
            'filament.customer.resources.taxes.index',
            'filament.customer.resources.taxes.create',
            'filament.customer.resources.taxes.edit',
            'filament.customer.resources.outlets.index',
            'filament.customer.resources.outlets.create',
            'filament.customer.resources.outlets.edit',
            'filament.customer.resources.staff.index',
            'filament.customer.resources.staff.create',
            'filament.customer.resources.staff.edit',
            'filament.customer.resources.role-groups.index',
            'filament.customer.resources.role-groups.create',
            'filament.customer.resources.role-groups.edit',
        ],
    ],
];
