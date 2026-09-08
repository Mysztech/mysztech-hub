<?php

/**
 * Throwaway: every enum-backed column's PostgreSQL CHECK is built from
 * <Enum>::toValues(), which spatie/enum derives from the class `@method`
 * docblock — not the values()/labels() arrays. An entry added to values()
 * but not the docblock is silently dropped, so the CHECK ends up narrower
 * than the MySQL enum and db:copy-mysql-to-pgsql fails on any row using the
 * missing value (this is exactly what happened to PrintReceiptCacheStatusEnum
 * / print_receipt_cache.status).
 *
 * For each enum column: compares <Enum>::toValues() against the DISTINCT
 * values actually present in the MySQL source.
 *
 *   php artisan tinker storage/enum_audit.php
 */

use Illuminate\Support\Facades\DB;

$columns = [
    ['item_representations', 'shape', \App\Enums\ItemShapeEnum::class],
    ['receipt_items', 'sold_by', \App\Enums\ItemSoldByEnum::class],
    ['items', 'sold_by', \App\Enums\ItemSoldByEnum::class],
    ['payment_types', 'payment_type_category', \App\Enums\PaymentTypeCategoryEnum::class],
    ['receipts', 'receipt_status', \App\Enums\ReceiptStatusEnum::class],
    ['taxes', 'type', \App\Enums\TaxTypeEnum::class],
    ['taxes', 'option', \App\Enums\TaxOptionEnum::class],
    ['discounts', 'type', \App\Enums\DiscountTypeEnum::class],
    ['discounts', 'option', \App\Enums\DiscountOptionEnum::class],
    ['cash_managements', 'type', \App\Enums\CashManagementTypeEnum::class],
    ['printing_logs', 'status', \App\Enums\PrintingLogStatusEnum::class],
    ['printing_logs', 'printer_interface', \App\Enums\PrinterInterfaceEnum::class],
    ['suppliers', 'type', \App\Enums\SupplierPaymentType::class],
    ['print_receipt_cache', 'status', \App\Enums\PrintReceiptCacheStatusEnum::class],
];

$problems = 0;

foreach ($columns as [$table, $column, $enum]) {
    try {
        $allowed = collect($enum::toValues())->map(fn ($v) => (string) $v);

        $present = collect(DB::connection('mysql')->table($table)->distinct()->pluck($column))
            ->reject(fn ($v) => $v === null || $v === '')
            ->map(fn ($v) => (string) $v);

        $missing = $present->diff($allowed)->values();

        $status = $missing->isEmpty() ? 'ok' : 'MISSING FROM CHECK: '.$missing->implode(', ');
        if ($missing->isNotEmpty()) {
            $problems++;
        }

        printf("  %-22s %-22s allowed=[%s] present=[%s]  %s\n",
            $table, $column, $allowed->implode(','), $present->sort()->implode(','), $status);
    } catch (\Throwable $e) {
        $problems++;
        printf("  %-22s %-22s ERROR: %s\n", $table, $column, $e->getMessage());
    }
}

echo $problems === 0
    ? "\nAll enum columns fine.\n"
    : "\n{$problems} enum column(s) need the missing value added to the enum's \@method docblock.\n";
