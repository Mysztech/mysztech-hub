<?php

namespace App\Enums;

use Spatie\Enum\Laravel\Enum;

/**
 * @method static self AccessBackOffice()
 * @method static self AccessPOS()
 * @method static self ViewSalesReport()
 * @method static self CancelReceipt()
 * @method static self ManageItem()
 * @method static self ManageEmployee()
 * @method static self ManageCustomer()
 * @method static self EditGeneralSettings()
 * @method static self ManageBillings()
 * @method static self ManagePaymentType()
 * @method static self ManageTax()
 * @method static self ManageDepartmentPrinter()
 * @method static self ManageOrderOption()
 * @method static self ManagePOSDevice()
 * @method static self ManageInventory()
 * @method static self AcceptPayment()
 * @method static self ManageAllOpenOrder()
 * @method static self VoidSavedItemsInOpenOrder()
 * @method static self OpenCashDrawerWithoutMakingSale()
 * @method static self ViewAllReceipt()
 * @method static self PerformRefund()
 * @method static self ViewShiftReport()
 * @method static self ChangeSettings()
 */

final class PermissionEnum extends Enum
{
    protected static function values(): array
    {
        return [
            'AccessBackOffice' => "web::access_back_office",
            'ViewSalesReport' => "web::view_sales_report",
            'CancelReceipt' => "web::cancel_receipt",
            'ManageItem' => "web::manage_item",
            'ManageEmployee' => "web::manage_employee",
            'ManageCustomer' => "web::manage_customer",
            'EditGeneralSettings' => "web::edit_general_settings",
            'ManageBillings' => "web::manage_billing",
            'ManagePaymentType' => "web::manage_payment_type",
            'ManageTax' => "web::manage_tax",
            'ManageDepartmentPrinter' => "web::manage_department_printer",
            'ManageOrderOption' => "web::manage_order_option",
            'ManagePOSDevice' =>  "web::manage_pos_device",
            'ManageInventory' => "web::manage_inventory",
            'AccessPOS' => "pos::access_pos",
            'AcceptPayment' => "pos::accept_payment",
            'ManageAllOpenOrder' => "pos::manage_all_open_order",
            'VoidSavedItemsInOpenOrder' => "pos::void_saved_items_in_open_order",
            'OpenCashDrawerWithoutMakingSale' => "pos::open_cash_drawer_without_making_sale",
            'ViewAllReceipt' => "pos::view_all_receipt",
            'PerformRefund' => "pos::perform_refund",
            'ViewShiftReport' => "pos::view_shift_report",
            'ChangeSettings' => "pos::change_settings",
        ];
    }

    protected static function labels(): array
    {
        return [
            'AccessBackOffice' => "Access Management Hub",
            'ViewSalesReport' => "View Sales Report",
            'CancelReceipt' => "Cancel Receipt",
            'ManageItem' => "Manage Item",
            'ManageEmployee' => "Manage Employee",
            'ManageCustomer' => "Manage Customer",
            'EditGeneralSettings' => "Edit General Settings",
            'ManageBillings' => "Manage Billings",
            'ManagePaymentType' => "Manage Payment Type",
            'ManageTax' => "Manage Tax",
            'ManageDepartmentPrinter' => "Manage Department Printer",
            'ManageOrderOption' => "Manage Order Option",
            'ManagePOSDevice' =>  "Manage POS Device",
            'ManageInventory' => "Manage Inventory",
            'AccessPOS' => "Access POS",
            'AcceptPayment' => "Accept Payment",
            'ManageAllOpenOrder' => "Manage All Open Order",
            'VoidSavedItemsInOpenOrder' => "Void Saved Items In Open Order",
            'OpenCashDrawerWithoutMakingSale' => "Open Cash Drawer Without Making Sale",
            'ViewAllReceipt' => "View All Receipt",
            'PerformRefund' => "Perform Refund",
            'ViewShiftReport' => "View Shift Report",
            'ChangeSettings' => "Change Settings",
        ];
    }
}
