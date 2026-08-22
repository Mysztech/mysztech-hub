# Sales by Outlet — implementation plan

## Recommended architecture

Implement this as a server-rendered Filament customer-panel report, following
`SalesByEmployee` rather than adding an API, database table, or manual panel
registration. The report will aggregate `Outlet::receipts()` using the same
receipt-level metrics, shared filters, permission, and export flow as the
existing Sales by Staff page.

## Files to add or modify

1. Add `app/Filament/Customer/Pages/SalesByOutlet.php`.
   - Model it on `SalesByEmployee`: `Page implements HasForms, HasTable` with
     `HasDashboardFilter`, `InteractsWithForms`, `InteractsWithTable`, URL
     filter state, 5-second polling, and `ViewSalesReport` access control.
   - Set the Dashboard navigation group, title/navigation label `Sales By
     Outlet`, view `filament.customer.pages.sales-by-outlet`, and slug
     `sales-by-outlet`.
   - Use `dashboardFilters(Outlet::class)` and add a Filament `ExportAction`
     with a 100,000-row cap.
   - Build the base parent query with `Outlet::query()` so normal company
     scoping is retained. Do not remove global scopes.
   - Apply the shared period/year (period wins), hour, staff, order option,
     POS device, and customer filters to the related `receipts` query.
   - If `filterOutlet` is selected, also restrict the parent query with
     `whereKey($outletIds)`. This prevents other outlets appearing as
     zero-value rows; use the same filter inside the related receipts query.
   - Use `withSum` aliases for normal receipts:
     `gross_sale_amount` (`gross_sale`), `discount_amount`
     (`total_discount`), `net_sale_amount` (`net_sale`), `tax_amount`
     (`total_taxes`), and `payable_amount` (`payable_amount`). Use refunded
     receipts for `refund_amount` (`payable_amount`). Count normal and
     refunded receipts as `receipts_count` with a grouped `whereIn` status
     condition. Cancelled receipts contribute to no metric.
   - Render Outlet, Gross Sales, Refunds, Discounts, Net Sales, Taxes,
     Payable Amount, and Total Receipt. Match the existing two-decimal
     numeric formatting, zero defaults, and descending gross-sales sort.

2. Add `resources/views/filament/customer/pages/sales-by-outlet.blade.php`.
   - Copy the minimal structure from `sales-by-employee.blade.php` to render
     the page form and table.

3. Add `app/Filament/Exports/SalesByOutletExporter.php`.
   - Set the export model to `Outlet::class`.
   - In `modifyQuery`, read the existing shared-filter session key and call
     `SalesByOutlet::generateQuery()`. The exporter must expose the same
     columns and aliases as the table, so screen and export figures cannot
     drift.
   - Follow the existing Sales by Staff completion notification and export
     defaults.

4. Update `config/permission-routes.php`.
   - Add `filament.customer.pages.sales-by-outlet` to the
     `ViewSalesReport` route list. The customer panel discovers pages
     automatically, so no panel-provider registration is needed.

## Important implementation decisions

- Default report population: show every company-scoped outlet, including
  zero-sales outlets, when no outlet filter is selected. This is consistent
  with the parent-model report pattern. Do not add `whereHas('receipts')`
  unless product explicitly wants to hide zero activity.
- Security: related receipt aggregates already use the application’s staff and
  outlet scopes. The parent outlet list is company-scoped but not inherently
  outlet-assignment-scoped. Confirm whether staff may see names of other
  outlets in their company; if not, intersect the parent query with the
  signed-in staff member’s assigned outlet IDs, in both UI and export paths.
- Metric semantics: preserve the Sales by Staff convention initially—normal
  `net_sale` is displayed independently and refunds are displayed separately.
  Confirm before implementation if “Net Sales” should instead be a
  post-refund value.
- Do not add a database index in the first implementation. Profile the
  generated aggregate query against production-scale data first; if needed,
  choose an index based on the plan (likely led by `outlet_id`, `created_at`,
  and `receipt_status`).

## Verification

1. Run formatting and the relevant test suite after implementation
   (`vendor/bin/pint --dirty` and `php artisan test --filter=SalesByOutlet`).
2. Add a focused feature test for query aliases and status policy: normal
   receipts contribute sales; refunded receipts contribute only refunds;
   cancelled and out-of-period receipts are excluded; counts include normal
   plus refunded receipts.
3. Cover all dashboard filters, especially `filterOutlet`, to assert only
   selected outlet rows and receipts are included.
4. Test company/outlet scoping under a non-admin user and test permission
   denial without `web::view_sales_report`.
5. Seed the shared filter session and compare `SalesByOutletExporter`’s query
   with the page query to verify export parity. Manually open
   `/sales-by-outlet`, change filters, confirm the table refreshes, and
   download an export with matching values.
