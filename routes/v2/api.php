<?php

use App\Http\Controllers\api\v1\AppVersionController;
use App\Http\Controllers\api\v1\AuthController;
use App\Http\Controllers\api\v1\CashDrawerLogController;
use App\Http\Controllers\api\v1\CashManagementController;
use App\Http\Controllers\api\v1\CategoryController;
use App\Http\Controllers\api\v1\CategoryDiscountController;
use App\Http\Controllers\api\v1\CategoryTaxController;
use App\Http\Controllers\api\v1\CompanyFeatureController;
use App\Http\Controllers\api\v1\CustomerController;
use App\Http\Controllers\api\v1\DeletedModelController;
use App\Http\Controllers\api\v1\DeletedPivotController;
use App\Http\Controllers\api\v1\DepartmentPrinterController;
use App\Http\Controllers\api\v1\DiscountController;
use App\Http\Controllers\api\v1\DiscountItemController;
use App\Http\Controllers\api\v1\DiscountOutletController;
use App\Http\Controllers\api\v1\DiscountSaleItemController;
use App\Http\Controllers\api\v1\EmailController;
use App\Http\Controllers\api\v1\FeatureController;
use App\Http\Controllers\api\v1\ForgotPasswordController;
use App\Http\Controllers\api\v2\Internal\HqController;
use App\Http\Controllers\api\v1\InventoryController;
use App\Http\Controllers\api\v1\InventoryOutletController;
use App\Http\Controllers\api\v1\InventoryTransactionController;
use App\Http\Controllers\api\v1\ItemController;
use App\Http\Controllers\api\v1\ItemModifierController;
use App\Http\Controllers\api\v1\ItemOutletController;
use App\Http\Controllers\api\v1\ItemOutletPriceController;
use App\Http\Controllers\api\v1\ItemRepresentationController;
use App\Http\Controllers\api\v1\ItemTaxController;
use App\Http\Controllers\api\v1\ModifierController;
use App\Http\Controllers\api\v1\ModifierOptionController;
use App\Http\Controllers\api\v1\OrderOptionController;
use App\Http\Controllers\api\v1\OrderOptionTaxController;
use App\Http\Controllers\api\v1\OutletController;
use App\Http\Controllers\api\v1\OutletPaymentTypeController;
use App\Http\Controllers\api\v1\OutletTaxController;
use App\Http\Controllers\api\v1\PageController;
use App\Http\Controllers\api\v1\PageItemController;
use App\Http\Controllers\api\v1\PaymentTypeController;
use App\Http\Controllers\api\v1\PendingChangesController;
use App\Http\Controllers\api\v1\PermissionController;
use App\Http\Controllers\api\v1\PosDeviceController;
use App\Http\Controllers\api\v1\PredefinedOrderController;
use App\Http\Controllers\api\v1\PrinterSettingController;
use App\Http\Controllers\api\v1\PrintingLogController;
use App\Http\Controllers\api\v1\PrintReceiptCacheController;
use App\Http\Controllers\api\v1\ReceiptController;
use App\Http\Controllers\api\v1\ReceiptItemController;
use App\Http\Controllers\api\v1\ReceiptSettingsController;
use App\Http\Controllers\api\v1\SaleController;
use App\Http\Controllers\api\v1\SaleItemController;
use App\Http\Controllers\api\v1\SaleModifierController;
use App\Http\Controllers\api\v1\SaleModifierOptionController;
use App\Http\Controllers\api\v1\SaleVariantOptionController;
use App\Http\Controllers\api\v1\ShiftController;
use App\Http\Controllers\api\v1\SlideshowController;
use App\Http\Controllers\api\v1\StaffController;
use App\Http\Controllers\api\v1\SupplierController;
use App\Http\Controllers\api\v1\SyncCheckController;
use App\Http\Controllers\api\v1\TableController;
use App\Http\Controllers\api\v1\TableSectionController;
use App\Http\Controllers\api\v1\TaxController;
use App\Http\Controllers\api\v1\TimecardController;
use App\Http\Controllers\api\v1\UserController;
use App\Http\Controllers\api\v1\VariantOptionController;
use App\Http\Controllers\api\v1\WorldCityController;
use App\Http\Controllers\api\v1\WorldCountryController;
use App\Http\Controllers\api\v1\WorldDivisionController;
use App\Http\Controllers\api\v2\AccessControlController;
use App\Http\Controllers\api\v2\DataCleanupController;
use App\Http\Controllers\api\v2\DebugReportController;
use App\Http\Controllers\api\v2\KitchenDisplayController;
use App\Http\Controllers\api\v2\KitchenTicketController;
use App\Http\Middleware\EnsureKitchenDisplayToken;
use App\Http\Middleware\RejectKitchenDisplayToken;
use App\Http\Middleware\AuthenticateStaffSessionRelease;
use Illuminate\Support\Facades\Route;

    // Only authorize developer can use this API by providing the API key using X-Authorization key in the header
    // middleware('auth.apikey')->
    Route::prefix('v2')->name('v2.')->group(function () {
    Route::prefix('internal/hq')->middleware('hq.service-key')->group(function () {
    Route::get('directory/divisions', [HqController::class, 'divisions']);
    Route::get('directory/companies', [HqController::class, 'companies']);
    Route::get('directory/outlets', [HqController::class, 'outlets']);
    Route::get('reports/overview', [HqController::class, 'overview']);
    Route::get('reports/sales-trend', [HqController::class, 'salesTrend']);
    Route::get('reports/rankings', [HqController::class, 'rankings']);
    Route::get('reports/transactions', [HqController::class, 'transactions']);
    Route::get('reports/outlet/{outletId}', [HqController::class, 'outlet']);
    Route::get('reports/outlet/{outletId}/health', [HqController::class, 'health']);
    });


    // Route::group(function () {
    // Email verification
    Route::prefix('email')->name('email.')->group(function () {
        // Verify email
        Route::post('verify', [AuthController::class, 'verifyEmail'])->name('verify');
        // Resend email verification
        Route::post('resend', [AuthController::class, 'resendEmailVerification'])->name('resend');
    });

    Route::post('validate-license-key', [AuthController::class, 'validateLicenceKey']);

    Route::post('login', [AuthController::class, 'login']);

    // World Data - Public endpoints (No authentication required)
    Route::prefix('world')->name('world.')->group(function () {
        Route::get('countries/list', [WorldCountryController::class, 'list'])->name('listCountries');
        Route::get('countries/{id}', [WorldCountryController::class, 'show'])->name('showCountry');
        Route::get('divisions/list', [WorldDivisionController::class, 'list'])->name('listDivisions');
        Route::get('divisions/{id}', [WorldDivisionController::class, 'show'])->name('showDivision');
        Route::get('cities/list', [WorldCityController::class, 'list'])->name('listCities');
        Route::get('cities/{id}', [WorldCityController::class, 'show'])->name('showCity');
    });

    // Forgot Password
    Route::prefix('forgot-password')->name('forgot-password.')->group(function () {
        // Send otp to user email
        Route::post('send-otp', [ForgotPasswordController::class, 'sendOtp'])->name('sendOtp');
        // Verify otp number and change password
        Route::post('change-password', [ForgotPasswordController::class, 'changePassword'])->name('changePassword');
    });

    // App Versions
    Route::get('app-versions/list', [AppVersionController::class, 'list'])->name('listAppVersions');
    Route::get('app-versions/{id}', [AppVersionController::class, 'show'])->name('showAppVersion');

    // This deliberately does not use auth:sanctum: it also accepts a retry of
    // the just-released, expired staff token and is a no-op after the first call.
    Route::post('staff-session/logout', [AuthController::class, 'logoutStaffSession'])
        ->middleware(AuthenticateStaffSessionRelease::class)
        ->name('staff-session.logout');

    Route::middleware(['auth:sanctum', EnsureKitchenDisplayToken::class])->group(function () {
        Route::get('kitchen-tickets', [KitchenTicketController::class, 'index']);
        Route::patch('kitchen-tickets/{kitchenTicket}/status', [KitchenTicketController::class, 'updateStatus']);
        Route::post('kitchen-tickets/{kitchenTicket}/ack', [KitchenTicketController::class, 'acknowledge']);
    });

    // Protected POS/back-office routes. Display credentials are explicitly rejected
    // here so they cannot inherit the paired staff user's broader POS permissions.
    Route::middleware(['auth:sanctum', RejectKitchenDisplayToken::class])->group(function () {
        // Kitchen display provisioning is performed by a staff/POS token.
        Route::post('kitchen-displays/pair/start', [KitchenDisplayController::class, 'startPairing'])->middleware('throttle:10,1');
        Route::post('kitchen-displays/{kitchenDisplay}/pair/confirm', [KitchenDisplayController::class, 'confirmPairing'])->middleware('throttle:10,1');
        Route::get('kitchen-displays', [KitchenDisplayController::class, 'index']);
        Route::patch('kitchen-displays/{kitchenDisplay}', [KitchenDisplayController::class, 'update']);
        Route::delete('kitchen-displays/{kitchenDisplay}', [KitchenDisplayController::class, 'destroy']);
        Route::post('kitchen-displays/{kitchenDisplay}/test', [KitchenDisplayController::class, 'test']);

        // To logout
        Route::get('logout', [AuthController::class, 'logout']);

        Route::post('login-pin', [AuthController::class, 'loginPin']);

        // Cash Management
        Route::get('cash-managements/list', [CashManagementController::class, 'list'])->name('listCashManagements');
        Route::get('cash-managements/{id}', [CashManagementController::class, 'show'])->name('showCashManagement');

        // Categories
        Route::get('categories/list', [CategoryController::class, 'list'])->name('listCategories');
        Route::get('categories/{id}', [CategoryController::class, 'show'])->name('showCategory');
        Route::get('category-discount/list', [CategoryDiscountController::class, 'list'])->name('listCategoryDiscount');
        Route::get('category-discount/{id}', [CategoryDiscountController::class, 'show'])->name('showCategoryDiscount');
        Route::get('category-tax/list', [CategoryTaxController::class, 'list'])->name('listCategoryTax');
        Route::get('category-tax/{id}', [CategoryTaxController::class, 'show'])->name('showCategoryTax');

        // Customers
        Route::get('customers/list', [CustomerController::class, 'list'])->name('listCustomers');
        Route::get('customers/{id}', [CustomerController::class, 'show'])->name('showCustomer');

        // Deleted Models
        Route::get('/deleted-models/list', [DeletedModelController::class, 'list']);
        Route::get('/deleted-models/{id}', [DeletedModelController::class, 'show']);

        // Deleted Pivots
        Route::get('/deleted-pivots/list', [DeletedPivotController::class, 'list']);
        Route::get('/deleted-pivots/{id}', [DeletedPivotController::class, 'show']);

        // Discounts and Discount Items
        Route::get('discounts/list', [DiscountController::class, 'list'])->name('listDiscounts');
        Route::get('discounts/{id}', [DiscountController::class, 'show'])->name('showDiscount');
        Route::get('discount-items/list', [DiscountItemController::class, 'list'])->name('listDiscountItems');
        Route::get('discount-items/{id}', [DiscountItemController::class, 'show'])->name('showDiscountItem');
        Route::get('discount-outlet/list', [DiscountOutletController::class, 'list'])->name('listDiscountOutlet');
        Route::get('discount-outlet/{id}', [DiscountOutletController::class, 'show'])->name('showDiscountOutlet');
        Route::get('discount-sale-items/list', [DiscountSaleItemController::class, 'list'])->name('listDiscountSaleItems');
        Route::get('discount-sale-items/{id}', [DiscountSaleItemController::class, 'show'])->name('showDiscountSaleItem');

        // Inventory and Suppliers
        Route::get('inventories/list', [InventoryController::class, 'list'])->name('listInventories');
        Route::get('inventories/{id}', [InventoryController::class, 'show'])->name('showInventory');
        Route::get('inventory-transactions/list', [InventoryTransactionController::class, 'list'])->name('listInventoryTransactions');
        Route::get('inventory-transactions/{id}', [InventoryTransactionController::class, 'show'])->name('showInventoryTransaction');
        Route::get('inventory-outlet/list', [InventoryOutletController::class, 'list'])->name('listInventoryOutlet');
        Route::get('inventory-outlet/{id}', [InventoryOutletController::class, 'show'])->name('showInventoryOutlet');

        Route::get('suppliers/list', [SupplierController::class, 'list'])->name('listSuppliers');
        Route::post('suppliers', [SupplierController::class, 'store'])->name('storeSupplier');
        Route::get('suppliers/{id}', [SupplierController::class, 'show'])->name('showSupplier');
        Route::put('suppliers/{id}', [SupplierController::class, 'update'])->name('updateSupplier');
        Route::delete('suppliers/{id}', [SupplierController::class, 'destroy'])->name('destroySupplier');

        // Items, Item Representations, Item Taxes, and Item Modifiers
        Route::get('items/list', [ItemController::class, 'list'])->name('listItems');
        Route::get('items/{id}', [ItemController::class, 'show'])->name('showItem');
        Route::get('item-representations/list', [ItemRepresentationController::class, 'list'])->name('listItemRepresentations');
        Route::get('item-representations/{id}', [ItemRepresentationController::class, 'show'])->name('showItemRepresentation');
        Route::get('item-taxes/list', [ItemTaxController::class, 'list'])->name('listItemTaxes');
        Route::get('item-taxes/{id}', [ItemTaxController::class, 'show'])->name('showItemTax');
        Route::get('item-modifiers/list', [ItemModifierController::class, 'list'])->name('listItemModifiers');
        Route::get('item-modifiers/{id}', [ItemModifierController::class, 'show'])->name('showItemModifier');
        Route::get('item-outlet/list', [ItemOutletController::class, 'list'])->name('listItemOutlet');
        Route::get('item-outlet-prices/list', [ItemOutletPriceController::class, 'list'])->name('listItemOutletPrices');
        Route::get('item-outlet-prices/{id}', [ItemOutletPriceController::class, 'show'])->name('showItemOutletPrice');
        Route::get('item-outlet/{id}', [ItemOutletController::class, 'show'])->name('showItemOutlet');

        // Modifiers and Modifier Options
        Route::get('modifiers/list', [ModifierController::class, 'list'])->name('listModifiers');
        Route::get('modifiers/{id}', [ModifierController::class, 'show'])->name('showModifier');
        Route::get('modifier-options/list', [ModifierOptionController::class, 'list'])->name('listModifierOptions');
        Route::get('modifier-options/{id}', [ModifierOptionController::class, 'show'])->name('showModifierOption');

        // Order Options
        Route::get('order-options/list', [OrderOptionController::class, 'list'])->name('listOrderOptions');
        Route::get('order-options/{id}', [OrderOptionController::class, 'show'])->name('showOrderOption');
        Route::get('order-option-tax/list', [OrderOptionTaxController::class, 'list'])->name('listOrderOptionTax');
        Route::get('order-option-tax/{id}', [OrderOptionTaxController::class, 'show'])->name('showOrderOptionTax');

        // Pages and Page Items
        Route::get('pages/list', [PageController::class, 'list'])->name('listPages');
        Route::get('pages/{id}', [PageController::class, 'show'])->name('showPage');
        Route::get('page-items/list', [PageItemController::class, 'list'])->name('listPageItems');
        Route::get('page-items/{id}', [PageItemController::class, 'show'])->name('showPageItem');

        // Payment Types
        Route::get('payment-types/list', [PaymentTypeController::class, 'list'])->name('listPaymentTypes');
        Route::get('payment-types/{id}', [PaymentTypeController::class, 'show'])->name('showPaymentType');
        Route::get('outlet-payment-types/list', [OutletPaymentTypeController::class, 'list'])->name('listOutletPaymentTypes');
        Route::get('outlet-payment-types/{id}', [OutletPaymentTypeController::class, 'show'])->name('showOutletPaymentType');

        // Predefined Orders
        Route::get('predefined-orders/list', [PredefinedOrderController::class, 'list'])->name('listPredefinedOrders');
        Route::get('predefined-orders/{id}', [PredefinedOrderController::class, 'show'])->name('showPredefinedOrder');

        // Printer Settings and Department Printers
        Route::get('printer-settings/list', [PrinterSettingController::class, 'list'])->name('listPrinterSettings');
        Route::get('printer-settings/{id}', [PrinterSettingController::class, 'show'])->name('showPrinterSetting');
        Route::get('print-receipt-cache/list', [PrintReceiptCacheController::class, 'list'])->name('listPrintReceiptCache');
        Route::get('print-receipt-cache/{id}', [PrintReceiptCacheController::class, 'show'])->name('showPrintReceiptCache');
        Route::get('department-printers/list', [DepartmentPrinterController::class, 'list'])->name('listDepartmentPrinters');
        Route::get('department-printers/{id}', [DepartmentPrinterController::class, 'show'])->name('showDepartmentPrinter');

        // Receipts, Receipt Items, and Receipt Settings
        Route::get('receipts/list', [ReceiptController::class, 'list'])->name('listReceipts');
        Route::get('receipts/{id}', [ReceiptController::class, 'show'])->name('showReceipt');
        Route::get('receipt-items/list', [ReceiptItemController::class, 'list'])->name('listReceiptItems');
        Route::get('receipt-items/{id}', [ReceiptItemController::class, 'show'])->name('showReceiptItem');
        Route::get('receipt-settings/list', [ReceiptSettingsController::class, 'list'])->name('listReceiptSettings');
        Route::get('receipt-settings/{id}', [ReceiptSettingsController::class, 'show'])->name('showReceiptSettings');
        Route::post('send-receipt', [EmailController::class, 'sendReceiptEmail'])->name('sendReceiptEmail');

        // Sales, Sale Items, Sale Modifiers, Sale Modifier Options, and Sale Variant Options
        Route::get('sales/list', [SaleController::class, 'list'])->name('listSales');
        Route::get('sales/{id}', [SaleController::class, 'show'])->name('showSale');
        Route::get('sale-items/list', [SaleItemController::class, 'list'])->name('listSaleItems');
        Route::get('sale-items/{id}', [SaleItemController::class, 'show'])->name('showSaleItem');
        Route::get('sale-modifiers/list', [SaleModifierController::class, 'list'])->name('listSaleModifiers');
        Route::get('sale-modifiers/{id}', [SaleModifierController::class, 'show'])->name('showSaleModifier');
        Route::get('sale-modifier-options/list', [SaleModifierOptionController::class, 'list'])->name('listSaleModifierOptions');
        Route::get('sale-modifier-options/{id}', [SaleModifierOptionController::class, 'show'])->name('showSaleModifierOption');
        Route::get('sale-variant-options/list', [SaleVariantOptionController::class, 'list'])->name('listSaleVariantOptions');
        Route::get('sale-variant-options/{id}', [SaleVariantOptionController::class, 'show'])->name('showSaleVariantOption');

        // Staff, Users, and Permissions
        Route::get('staffs/list', [StaffController::class, 'list'])->name('listStaffs');
        Route::get('staffs/{id}', [StaffController::class, 'show'])->name('showStaff');
        Route::get('users/list', [UserController::class, 'list'])->name('listUsers');
        Route::get('users/{id}', [UserController::class, 'show'])->name('showUser');
        Route::get('permissions/list', [PermissionController::class, 'list2'])->name('listPermissions2');
        Route::get('permissions/all', [PermissionController::class, 'all2'])->name('allPermissions2');

        // Taxes
        Route::get('taxes/list', [TaxController::class, 'list'])->name('listTaxes');
        Route::get('taxes/{id}', [TaxController::class, 'show'])->name('showTax');

        // Variant Options
        Route::get('variant-options/list', [VariantOptionController::class, 'list'])->name('listVariantOptions');
        Route::get('variant-options/{id}', [VariantOptionController::class, 'show'])->name('showVariantOption');

        // Outlets and Devices
        Route::get('outlets/list', [OutletController::class, 'list'])->name('listOutlets');
        Route::get('outlets/{id}', [OutletController::class, 'show'])->name('showOutlet');
        Route::get('outlet-tax/list', [OutletTaxController::class, 'list'])->name('listOutletTax');
        Route::get('outlet-tax/{id}', [OutletTaxController::class, 'show'])->name('showOutletTax');
        Route::get('pos-devices/list', [PosDeviceController::class, 'list'])->name('listPosDevices');
        Route::get('pos-devices/{id}', [PosDeviceController::class, 'show'])->name('showPosDevice');

        // Shifts and Timecards
        Route::get('shifts/list', [ShiftController::class, 'list'])->name('listShifts');
        Route::get('shifts/{id}', [ShiftController::class, 'show'])->name('showShift');
        Route::get('timecards/list', [TimecardController::class, 'list'])->name('listTimecards');
        Route::get('timecards/{id}', [TimecardController::class, 'show'])->name('showTimecard');

        // Slideshow
        Route::get('slideshows/list', [SlideshowController::class, 'list'])->name('listSlideshows');
        Route::get('slideshows/{id}', [SlideshowController::class, 'show'])->name('showSlideshow');

        // Tables and Table Sections
        Route::get('tables/list', [TableController::class, 'list'])->name('listTables');
        Route::get('tables/{id}', [TableController::class, 'show'])->name('showTable');
        Route::get('table-sections/list', [TableSectionController::class, 'list'])->name('listTableSections');
        Route::get('table-sections/{id}', [TableSectionController::class, 'show'])->name('showTableSection');

        // Features
        Route::get('features/list', [FeatureController::class, 'list'])->name('listFeatures');
        Route::get('features/{id}', [FeatureController::class, 'show'])->name('showFeature');
        Route::get('feature-companies/list', [CompanyFeatureController::class, 'list'])->name('listFeatureCompanies');
        Route::get('feature-companies/{id}', [CompanyFeatureController::class, 'show'])->name('showCompanyFeature');

        // Logs
        // Route::post('logs/printing/insert', [PrintingLogController::class, 'insert'])->name('insertPrintingLog');
        // Route::post('logs/cash-drawer/insert', [CashDrawerLogController::class, 'insert'])->name('insertCashDrawerLog');

        Route::prefix('sync')->group(function () {
            // Check which models have changes since last sync
            Route::post('check', [SyncCheckController::class, 'checkChanges'])->name('checkSyncChanges');

            // Process pending changes from the mobile app
            Route::post('pending-changes', [PendingChangesController::class, 'sync'])->name('syncPendingChanges');
        });

        // Debug Reports - Mobile app endpoint to submit debug reports
        Route::post('debug-reports', [DebugReportController::class, 'store'])->name('storeDebugReport');

        // Queue corrupted-data cleanup for the caller's company (runs async)
        Route::post('data-cleanup', [DataCleanupController::class, 'run'])->name('runDataCleanup');

        // Access Controls
        Route::get('access-controls/list', [AccessControlController::class, 'list'])->name('listAccessControls');
        Route::get('access-controls/{id}', [AccessControlController::class, 'show'])->name('showAccessControl');
        Route::get('access-controls/company/{companyId}', [AccessControlController::class, 'showByCompany'])->name('showAccessControlByCompany');
    });
});
