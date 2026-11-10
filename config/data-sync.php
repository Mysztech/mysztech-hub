<?php

use App\Models\AccessControl;
use App\Models\AppVersion;
use App\Models\CashDrawerLog;
use App\Models\CashManagement;
use App\Models\Category;
use App\Models\CategoryDiscount;
use App\Models\CategoryTax;
use App\Models\CompanyFeature;
use App\Models\Customer;
use App\Models\DeletedSaleItem;
use App\Models\DepartmentPrinter;
use App\Models\Discount;
use App\Models\DiscountItem;
use App\Models\DiscountOutlet;
use App\Models\DiscountSaleItem;
use App\Models\ErrorLog;
use App\Models\Feature;
use App\Models\Inventory;
use App\Models\InventoryOutlet;
use App\Models\InventoryTransaction;
use App\Models\Item;
use App\Models\ItemModifier;
use App\Models\ItemOutletPrice;
use App\Models\ItemPackagingSet;
use App\Models\ItemPackagingSetItem;
use App\Models\ItemRepresentation;
use App\Models\ItemTax;
use App\Models\Modifier;
use App\Models\ModifierOption;
use App\Models\OrderOption;
use App\Models\OrderOptionTax;
use App\Models\Outlet;
use App\Models\OutletPaymentType;
use App\Models\OutletTax;
use App\Models\Page;
use App\Models\PageItem;
use App\Models\PaymentType;
use App\Models\PosDevice;
use App\Models\PredefinedOrder;
use App\Models\PrinterSetting;
use App\Models\PrintingLog;
use App\Models\PrintReceiptCache;
use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Models\ReceiptSetting;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleItemTax;
use App\Models\SaleModifier;
use App\Models\SaleModifierOption;
use App\Models\SaleVariant;
use App\Models\SaleVariantOption;
use App\Models\Shift;
use App\Models\Slideshow;
use App\Models\Staff;
use App\Models\Supplier;
use App\Models\Table;
use App\Models\TableSection;
use App\Models\Tax;
use App\Models\Timecard;
use App\Models\User;
use App\Models\Variant;
use App\Models\VariantOption;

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
        AppVersion::class,
        // \App\Models\CashDrawerLog::class,
        CashManagement::class,
        Category::class,
        // \App\Models\Company::class,
        // \App\Models\Contact::class,
        Customer::class,
        // \App\Models\DeletedSaleItem::class,
        DepartmentPrinter::class,
        Discount::class,
        // \App\Models\ErrorLog::class,
        Feature::class,
        Inventory::class,
        InventoryTransaction::class,
        Item::class,
        ItemRepresentation::class,
        Modifier::class,
        ModifierOption::class,
        OrderOption::class,
        Outlet::class,
        Page::class,
        PageItem::class,
        PaymentType::class,
        PosDevice::class,
        PredefinedOrder::class,
        PrinterSetting::class,
        // \App\Models\PrintingLog::class,
        PrintReceiptCache::class,
        Receipt::class,
        ReceiptItem::class,
        ReceiptSetting::class,
        // \App\Models\RoleGroup::class,
        Sale::class,
        SaleItem::class,
        SaleItemTax::class,
        SaleModifier::class,
        SaleModifierOption::class,
        SaleVariant::class,
        SaleVariantOption::class,
        Shift::class,
        Slideshow::class,
        Staff::class,
        Supplier::class,
        Table::class,
        TableSection::class,
        Tax::class,
        // \App\Models\TaxSummary::class,
        Timecard::class,
        User::class,
        Variant::class,
        VariantOption::class,

        // Pivot Models
        CategoryDiscount::class,
        // \App\Models\CategoryModifier::class,
        CategoryTax::class,
        CompanyFeature::class,
        DiscountItem::class,
        DiscountOutlet::class,
        DiscountSaleItem::class,
        InventoryOutlet::class,
        ItemModifier::class,
        ItemPackagingSet::class,
        ItemPackagingSetItem::class,
        ItemOutletPrice::class,
        // \App\Models\ItemOutlet::class,
        ItemTax::class,
        // \App\Models\ModifierOutlet::class,
        OrderOptionTax::class,
        OutletPaymentType::class,
        // \App\Models\OutletRoleGroup::class,
        // \App\Models\OutletStaff::class,
        // \App\Models\OutletSupplier::class,
        OutletTax::class,
        // \App\Models\OutletVariant::class,
        AccessControl::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Models Accepted From POS Devices (Inbound Pending-Changes Sync)
    |--------------------------------------------------------------------------
    |
    | model_name in a pending-changes payload is client-supplied, so this is
    | an explicit allowlist of what App\Services\PendingChangesService may
    | create/update/delete on a device's behalf -- anything else is rejected
    | outright, regardless of what's broadcast to devices via tracked_models
    | above. Deliberately excluded, each for a concrete reason found in its
    | own $fillable:
    |   - User: fillable includes email/password -- account takeover.
    |   - AccessControl: fillable includes is_banned/is_active/end_date --
    |     lets a banned/expired company remove its own ban via sync.
    |   - AppVersion: fillable includes valid_until -- forced-update bypass.
    |   - Feature / CompanyFeature: fillable includes is_active -- unlocking
    |     a paid feature for a company without paying for it.
    | PosDevice is included despite having is_active in $fillable: toggling
    | it is a normal device-initiated event with real side effects already
    | wired up (PosDeviceObserver::updated() clears a staff's current shift
    | when a device deactivates), and nothing in the app enforces is_active
    | as a security gate on a device's own access.
    | CashDrawerLog, ErrorLog, PrintingLog and DeletedSaleItem are plain
    | audit/activity logs the client writes automatically during normal
    | shift/print/void flows (confirmed via isInsertToPending: true call
    | sites in the mobile app) -- none carry a field with the same class of
    | risk as the exclusions above, so they're included even though they
    | were commented out of tracked_models (that list is about the
    | separate outbound-broadcast concern, not inbound acceptance).
    | Add a model here only once its fillable attributes have been checked
    | for the same class of risk.
    |
    */
    'syncable_models' => [
        // Regular Models
        CashDrawerLog::class,
        CashManagement::class,
        Category::class,
        Customer::class,
        DeletedSaleItem::class,
        DepartmentPrinter::class,
        Discount::class,
        ErrorLog::class,
        Inventory::class,
        InventoryTransaction::class,
        Item::class,
        ItemRepresentation::class,
        Modifier::class,
        ModifierOption::class,
        OrderOption::class,
        Outlet::class,
        Page::class,
        PageItem::class,
        PaymentType::class,
        PosDevice::class,
        PredefinedOrder::class,
        PrinterSetting::class,
        PrintingLog::class,
        PrintReceiptCache::class,
        Receipt::class,
        ReceiptItem::class,
        ReceiptSetting::class,
        Sale::class,
        SaleItem::class,
        SaleItemTax::class,
        SaleModifier::class,
        SaleModifierOption::class,
        SaleVariant::class,
        SaleVariantOption::class,
        Shift::class,
        Slideshow::class,
        Staff::class,
        Supplier::class,
        Table::class,
        TableSection::class,
        Tax::class,
        Timecard::class,
        Variant::class,
        VariantOption::class,

        // Pivot Models
        CategoryDiscount::class,
        CategoryTax::class,
        DiscountItem::class,
        DiscountOutlet::class,
        DiscountSaleItem::class,
        InventoryOutlet::class,
        ItemModifier::class,
        ItemTax::class,
        OrderOptionTax::class,
        OutletPaymentType::class,
        OutletTax::class,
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

    /*
    |--------------------------------------------------------------------------
    | Pending change trace
    |--------------------------------------------------------------------------
    |
    | PendingChangesService writes one pending_change_traces row per change a
    | device pushes (model, id, operation, outcome, device, batch). The
    | super-admin "Sync Change Traces" pages read it to show how often the
    | same record was deleted/updated and from where. Set enabled to false to
    | stop recording; pending-change-traces:prune trims rows past
    | retention_days.
    |
    | Every trace keeps the payload the device sent, whatever its outcome. For
    | models in payload_models, applied updates and deletes also keep the row as
    | it was just before the change, so a sequence of updates can be replayed
    | field by field. '*' means every model; list model classes to narrow it
    | (each model listed adds up to two snapshots per trace row). Long values are
    | cut and credentials masked; omit_fields are left out of every snapshot.
    |
    | Traces are diagnostics, not history: they are pruned after retention_days
    | (2, like the pusher trigger logs).
    |
    */
    'change_trace' => [
        'enabled' => env('SYNC_CHANGE_TRACE', true),
        'retention_days' => 2,
        'payload_models' => ['*'],
        'omit_fields' => [
            'print_data',
        ],
    ],
];
