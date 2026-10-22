<?php

use App\Http\Controllers\api\v1\AuthController;
use App\Http\Controllers\api\v1\CashDrawerLogController;
use App\Http\Controllers\api\v1\CashManagementController;
use App\Http\Controllers\api\v1\CategoryController;
use App\Http\Controllers\api\v1\CategoryDiscountController;
use App\Http\Controllers\api\v1\CategoryTaxController;
use App\Http\Controllers\api\v1\CustomerController;
use App\Http\Controllers\api\v1\DeletedModelController;
use App\Http\Controllers\api\v1\DepartmentPrinterController;
use App\Http\Controllers\api\v1\DiscountController;
use App\Http\Controllers\api\v1\DiscountItemController;
use App\Http\Controllers\api\v1\DiscountOutletController;
use App\Http\Controllers\api\v1\EmailController;
use App\Http\Controllers\api\v1\CompanyFeatureController;
use App\Http\Controllers\api\v1\FeatureController;
use App\Http\Controllers\api\v1\ForgotPasswordController;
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
use Illuminate\Support\Facades\Route;

// Only authorize developer can use this API by providing the API key using X-Authorization key in the header
// middleware('auth.apikey')->
Route::prefix('v1')->name('v1.')->group(function () {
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
        Route::get('divisions/list', [WorldDivisionController::class, 'list'])->name('listDivisions');
        Route::get('cities/list', [WorldCityController::class, 'list'])->name('listCities');
    });

    // Forgot Password
    Route::prefix('forgot-password')->name('forgot-password.')->group(function () {
        // Send otp to user email
        Route::post('send-otp', [ForgotPasswordController::class, 'sendOtp'])->name('sendOtp');
        // Verify otp number and change password
        Route::post('change-password', [ForgotPasswordController::class, 'changePassword'])->name('changePassword');
    });

    // Protected routes
    Route::middleware('auth:sanctum')->group(function () {
        // To logout
        Route::get('logout', [AuthController::class, 'logout']);

        Route::post('login-pin', [AuthController::class, 'loginPin']);

        // Cash Management
        Route::get('cash-managements/list', [CashManagementController::class, 'list'])->name('listCashManagements');

        // Categories
        Route::get('categories/list', [CategoryController::class, 'list'])->name('listCategories');
        Route::get('category-discount/list', [CategoryDiscountController::class, 'list'])->name('listCategoryDiscount');
        Route::get('category-tax/list', [CategoryTaxController::class, 'list'])->name('listCategoryTax');

        // Customers
        Route::get('customers/list', [CustomerController::class, 'list'])->name('listCustomers');

        // Deleted Models
        Route::get('/deleted-models/list', [DeletedModelController::class, 'list']);

        // Discounts and Discount Items
        Route::get('discounts/list', [DiscountController::class, 'list'])->name('listDiscounts');
        Route::get('discount-items/list', [DiscountItemController::class, 'list'])->name('listDiscountItems');
        Route::get('discount-outlet/list', [DiscountOutletController::class, 'list'])->name('listDiscountOutlet');

        // Inventory and Suppliers
        Route::get('inventories/list', [InventoryController::class, 'list'])->name('listInventories');
        Route::get('inventory-transactions/list', [InventoryTransactionController::class, 'list'])->name('listInventoryTransactions');
        Route::get('inventory-outlet/list', [InventoryOutletController::class, 'list'])->name('listInventoryOutlet');

        Route::get('suppliers/list', [SupplierController::class, 'list'])->name('listSuppliers');
        Route::post('suppliers', [SupplierController::class, 'store'])->name('storeSupplier');
        Route::get('suppliers/{id}', [SupplierController::class, 'show'])->name('showSupplier');
        Route::put('suppliers/{id}', [SupplierController::class, 'update'])->name('updateSupplier');
        Route::delete('suppliers/{id}', [SupplierController::class, 'destroy'])->name('destroySupplier');

        // Items, Item Representations, Item Taxes, and Item Modifiers
        Route::get('items/list', [ItemController::class, 'list'])->name('listItems');
        Route::get('item-representations/list', [ItemRepresentationController::class, 'list'])->name('listItemRepresentations');
        Route::get('item-taxes/list', [ItemTaxController::class, 'list'])->name('listItemTaxes');
        Route::get('item-modifiers/list', [ItemModifierController::class, 'list'])->name('listItemModifiers');
        Route::get('item-outlet/list', [ItemOutletController::class, 'list'])->name('listItemOutlet');
        Route::get('item-outlet-prices/list', [ItemOutletPriceController::class, 'list'])->name('listItemOutletPrices');

        // Modifiers and Modifier Options
        Route::get('modifiers/list', [ModifierController::class, 'list'])->name('listModifiers');
        Route::get('modifier-options/list', [ModifierOptionController::class, 'list'])->name('listModifierOptions');

        // Order Options
        Route::get('order-options/list', [OrderOptionController::class, 'list'])->name('listOrderOptions');
        Route::get('order-option-tax/list', [OrderOptionTaxController::class, 'list'])->name('listOrderOptionTax');

        // Pages and Page Items
        Route::get('pages/list', [PageController::class, 'list'])->name('listPages');
        Route::get('page-items/list', [PageItemController::class, 'list'])->name('listPageItems');

        // Payment Types
        Route::get('payment-types/list', [PaymentTypeController::class, 'list'])->name('listPaymentTypes');
        Route::get('payment-types/list', [PaymentTypeController::class, 'list'])->name('listPaymentTypes');
        Route::get('outlet-payment-types/list', [OutletPaymentTypeController::class, 'list'])->name('listOutletPaymentTypes');

        // Predefined Orders
        Route::get('predefined-orders/list', [PredefinedOrderController::class, 'list'])->name('listPredefinedOrders');

        // Printer Settings and Department Printers
        Route::get('printer-settings/list', [PrinterSettingController::class, 'list'])->name('listPrinterSettings');
        Route::get('print-receipt-cache/list', [PrintReceiptCacheController::class, 'list'])->name('listPrintReceiptCache');
        Route::get('department-printers/list', [DepartmentPrinterController::class, 'list'])->name('listDepartmentPrinters');

        // Receipts, Receipt Items, and Receipt Settings
        Route::get('receipts/list', [ReceiptController::class, 'list'])->name('listReceipts');
        Route::get('receipt-items/list', [ReceiptItemController::class, 'list'])->name('listReceiptItems');
        Route::get('receipt-settings/list', [ReceiptSettingsController::class, 'list'])->name('listReceiptSettings');
        Route::post('send-receipt', [EmailController::class, 'sendReceiptEmail'])->name('sendReceiptEmail');

        // Sales, Sale Items, Sale Modifiers, Sale Modifier Options, and Sale Variant Options
        Route::get('sales/list', [SaleController::class, 'list'])->name('listSales');
        Route::get('sale-items/list', [SaleItemController::class, 'list'])->name('listSaleItems');
        Route::get('sale-modifiers/list', [SaleModifierController::class, 'list'])->name('listSaleModifiers');
        Route::get('sale-modifier-options/list', [SaleModifierOptionController::class, 'list'])->name('listSaleModifierOptions');
        Route::get('sale-variant-options/list', [SaleVariantOptionController::class, 'list'])->name('listSaleVariantOptions');

        // Staff, Users, and Permissions
        Route::get('staffs/list', [StaffController::class, 'list'])->name('listStaffs');
        Route::get('users/list', [UserController::class, 'list'])->name('listUsers');
        Route::get('permissions/list', [PermissionController::class, 'list'])->name('listPermissions');
        Route::get('permissions/all', [PermissionController::class, 'all'])->name('allPermissions');
        Route::get('permissions/list2', [PermissionController::class, 'list2'])->name('listPermissions2');
        Route::get('permissions/all2', [PermissionController::class, 'all2'])->name('allPermissions2');

        // Taxes
        Route::get('taxes/list', [TaxController::class, 'list'])->name('listTaxes');

        // Variant Options
        Route::get('variant-options/list', [VariantOptionController::class, 'list'])->name('listVariantOptions');

        // Outlets and Devices
        Route::get('outlets/list', [OutletController::class, 'list'])->name('listOutlets');
        Route::get('outlet-tax/list', [OutletTaxController::class, 'list'])->name('listOutletTax');
        Route::get('pos-devices/list', [PosDeviceController::class, 'list'])->name('listPosDevices');

        // Shifts and Timecards
        Route::get('shifts/list', [ShiftController::class, 'list'])->name('listShifts');
        Route::get('timecards/list', [TimecardController::class, 'list'])->name('listTimecards');

        // Slideshow
        Route::get('slideshows/list', [SlideshowController::class, 'list'])->name('listSlideshows');

        // Tables and Table Sections
        Route::get('tables/list', [TableController::class, 'list'])->name('listTables');
        Route::get('table-sections/list', [TableSectionController::class, 'list'])->name('listTableSections');

        // Features
        Route::get('features/list', [FeatureController::class, 'list'])->name('listFeatures');
        Route::get('feature-companies/list', [CompanyFeatureController::class, 'list'])->name('listFeatureCompanies');

        // Logs
        // Route::post('logs/printing/insert', [PrintingLogController::class, 'insert'])->name('insertPrintingLog');
        // Route::post('logs/cash-drawer/insert', [CashDrawerLogController::class, 'insert'])->name('insertCashDrawerLog');

        Route::prefix('sync')->group(function () {
            // Check which models have changes since last sync
            Route::post('check', [SyncCheckController::class, 'checkChanges'])->name('checkSyncChanges');

            // Process pending changes from the mobile app
            Route::post('pending-changes', [PendingChangesController::class, 'sync'])->name('syncPendingChanges');
        });
    });
});
