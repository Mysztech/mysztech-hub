# Average-cost implementation plan

## Recommended scope

Add a default-off `uses_average_cost` item setting. When it is on, the Item Setup cost input becomes read-only and each tracked inventory belonging to that item calculates a perpetual weighted average from new, explicitly priced stock-in transactions. Existing `inventories.average_cost` remains the source of truth; it is already stored to four decimal places.

This includes variants: each variant inventory maintains its own average. It is company-wide across that inventory's outlets because the current schema stores one inventory average and aggregates the outlet quantities.

Do not replay historical transactions. On enabling the setting, seed the current inventory average from the existing manual item/variant cost, then only apply the method to future transactions. This avoids inventing values from missing historical costs.

## Implementation

1. Add the boolean migration and `Item` model cast/fillable field. In `app/Filament/Customer/Resources/Items/ItemResource.php`, add the checkbox near tracking and disable the simple and variant cost fields when it is selected. Require inventory tracking for the option.
2. Make the setting reach every linked inventory, including variant inventories whose links currently live in `variant_option_json`. Either store the mode on `inventories` and synchronize it from the Item save flow, or add an explicit ownership lookup; do not rely on `Inventory::item()` for variants.
3. Put a small shared average-cost update in the inventory-transaction write path, after `InventoryTransactionObserver::recalculateQuantities()` has established the actual signed quantity. For a costed inbound quantity `q` at price `p`, calculate `((current_quantity * average_cost) + (q * p)) / (current_quantity + q)`, rounded to four decimals. Update `last_cost` to `p`.
4. Preserve the average for stock-outs and negative adjustments; write that average to their transaction `unit_cost`/`total_cost` snapshot when no explicit historical cost is supplied. For positive adjustments, change the average only if the user entered a cost; otherwise value them at the existing average. Reject an inbound average calculation while total stock is negative rather than producing a misleading value.
5. Refactor all transaction writers to one service/transaction that locks the inventory row and its outlet pivot before creating the transaction, changing stock, and saving the average. Cover Goods Receive Notes, the stock-adjustment form, `Inventory::adjustStock`, and POS-sync writes. An observer-only lock is unsafe when callers do not share a database transaction.
6. Stop `Inventory::updateFromItem()` and related Item sync flows from overwriting calculated `average_cost`/`last_cost` for average-cost inventories. New inventories seed from manual cost before the option is enabled; average-cost inventories retain their computed values on ordinary Item edits.
7. Enforce the read-only rule outside Filament: imports and any write API must reject or ignore manual item/variant cost changes when the flag is on. Publish the calculated cost to the existing item/variant cost fields only if POS sale-costing currently consumes those fields; otherwise expose inventory average through the existing inventory sync payload. Confirm this integration before changing the external contract.
8. Define a correction policy before release. `OutletSalesResetService` bulk-deletes sale stock-outs and bypasses observers. It must retain/rebuild stock safely, and cost-affecting historical transaction edits/deletes must either be blocked or trigger an explicit ordered recalculation.

## Verification

- Add focused Pest coverage for opt-in seeding, first receipt, repeated receipts, separate variants, two outlets, stock-out, positive/negative adjustments, null vs deliberately-zero inbound cost, negative-stock rejection, manual-write rejection, and a rollback/concurrent-writer case.
- Extend the existing Goods Receive Note/Purchase Order and inventory-outlet sync tests rather than creating an unrelated suite.
- Exercise the Item Setup form: checked disables cost; unchecked preserves the latest computed cost as the new manual starting cost.
- Run the targeted Pest tests, then the full relevant inventory/item suite. Before implementation edits, rerun GitNexus impact analysis; its CLI returned no usable output during this planning pass.
