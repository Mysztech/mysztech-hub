<?php

namespace App\Enums;

use App\Filament\Customer\Resources\Customers\Exports\CustomerExporter;
use App\Filament\Customer\Resources\Inventories\Exports\InventoryExporter;
use App\Filament\Customer\Resources\InventoryTransactions\Exports\InventoryTransactionExporter;
use App\Filament\Exports\ReceiptExporter;
use App\Filament\Exports\SalesByCategoryExporter;
use App\Filament\Exports\SalesByItemExporter;
use App\Filament\Exports\SalesByOutletExporter;
use App\Filament\Exports\SalesByPaymentTypeExporter;
use App\Filament\Exports\SalesByStaffExporter;
use App\Filament\Exports\SalesByTaxExporter;
use App\Filament\Exports\SalesSummaryExporter;
use App\Filament\Exports\ShiftExporter;
use Filament\Actions\Exports\Exporter;

enum ReportTypeEnum: string
{
    case ItemsExport = 'items_export';
    case SalesSummary = 'sales_summary';
    case SalesByItem = 'sales_by_item';
    case SalesByCategory = 'sales_by_category';
    case SalesByStaff = 'sales_by_staff';
    case SalesByOutlet = 'sales_by_outlet';
    case SalesByPaymentType = 'sales_by_payment_type';
    case SalesByTax = 'sales_by_tax';
    case Receipts = 'receipts';
    case Shifts = 'shifts';
    case Customers = 'customers';
    case Inventory = 'inventory';
    case InventoryHistory = 'inventory_history';

    public function label(): string
    {
        return match ($this) {
            self::ItemsExport => 'Items export',
            self::SalesSummary => 'Sales summary',
            self::SalesByItem => 'Sales by item',
            self::SalesByCategory => 'Sales by category',
            self::SalesByStaff => 'Sales by employee',
            self::SalesByOutlet => 'Sales by outlet',
            self::SalesByPaymentType => 'Sales by payment type',
            self::SalesByTax => 'Sales by tax',
            self::Receipts => 'Receipts',
            self::Shifts => 'Shifts',
            self::Customers => 'Customers',
            self::Inventory => 'Inventory',
            self::InventoryHistory => 'Inventory history',
        };
    }

    /**
     * The Filament exporter that defines the columns of a data export, or null for the items export
     * (which has its own layout, see ItemsExport).
     *
     * @return class-string<Exporter>|null
     */
    public function exporter(): ?string
    {
        return match ($this) {
            self::ItemsExport => null,
            self::SalesSummary => SalesSummaryExporter::class,
            self::SalesByItem => SalesByItemExporter::class,
            self::SalesByCategory => SalesByCategoryExporter::class,
            self::SalesByStaff => SalesByStaffExporter::class,
            self::SalesByOutlet => SalesByOutletExporter::class,
            self::SalesByPaymentType => SalesByPaymentTypeExporter::class,
            self::SalesByTax => SalesByTaxExporter::class,
            self::Receipts => ReceiptExporter::class,
            self::Shifts => ShiftExporter::class,
            self::Customers => CustomerExporter::class,
            self::Inventory => InventoryExporter::class,
            self::InventoryHistory => InventoryTransactionExporter::class,
        };
    }

    /**
     * The section the report type is listed under in the Create Report form.
     */
    public function group(): string
    {
        return match ($this) {
            self::ItemsExport => 'Items',
            self::SalesSummary, self::SalesByItem, self::SalesByCategory, self::SalesByStaff, self::SalesByOutlet,
            self::SalesByPaymentType, self::SalesByTax, self::Receipts, self::Shifts => 'Sales',
            self::Customers => 'Customers',
            self::Inventory, self::InventoryHistory => 'Inventory',
        };
    }

    /**
     * The permission needed to create this report, the same one that opens the page it comes from.
     */
    public function permission(): string
    {
        return match ($this->group()) {
            'Items' => PermissionEnum::ManageItem()->value,
            'Sales' => PermissionEnum::ViewSalesReport()->value,
            'Customers' => PermissionEnum::ManageCustomer()->value,
            'Inventory' => PermissionEnum::ManageInventory()->value,
        };
    }

    public function isDataExport(): bool
    {
        return $this->exporter() !== null;
    }

    public static function forExporter(string $exporter): ?self
    {
        foreach (self::cases() as $type) {
            if ($type->exporter() === $exporter) {
                return $type;
            }
        }

        return null;
    }
}
