# Outlet-specific item pricing — implementation plan

## Recommended scope and pricing rules

Implement outlet-price overrides for every sellable item, including tracked and
untracked stock and item variants. Do not store the feature on `inventory_outlet`:
that table only exists while inventory tracking is enabled, and therefore cannot
price the full catalogue.

Add a dedicated `item_outlet_prices` table. A row is an override; its absence
means use the existing global price.

| Case | Resolved POS price |
| --- | --- |
| Outlet pricing enabled | One required override price per selected outlet and variant |
| Outlet pricing disabled | `items.price` or `variant_option_json[*].price` |
| Global price is null while disabled | Open-price item; POS prompts at sale time |

This keeps the global pricing model intact for disabled mode, differentiates a
free item from an open-price item, and makes outlet pricing unambiguous.

## Data model

1. Add a forward-only migration in `database/migrations/` creating
   `item_outlet_prices` with:
   - ULID primary key;
   - `item_id` and `outlet_id` foreign ULIDs with cascade deletion;
   - non-null `variant_key` string, using a fixed empty-string/base sentinel for
     a simple item and the existing variant JSON `id` for a variant;
   - non-null `selling_price decimal(16,4)`;
   - timestamps and a unique index on `(item_id, outlet_id, variant_key)` plus
     lookup indexes as appropriate.
2. Do not backfill rows: all existing outlets inherit their global catalogue
   price automatically. Do not alter the existing `items.price`, variant JSON,
   or `inventories.selling_price` columns.
3. Add `App\Models\ItemOutletPrice`, casts/fillable values, relationships to
   `Item` and `Outlet`, and an `Item::outletPrices()` relation. Provide a small,
   unit-testable resolver that takes item, outlet, and optional variant key and
   returns the override or the appropriate global value without converting null
   to zero.

## Admin workflow

4. Extend `app/Filament/Customer/Resources/Items/ItemResource.php` with an
   “Outlet prices” section shown only after at least one outlet is selected.
   Render one editable row per selected outlet for simple items; for variants,
   render outlet/variant combinations with the variant name. Each row should
   show the inherited global price and offer “Use global price” (deletes the
   override) or a numeric fixed price.
5. In `CreateItem.php` and `EditItem.php`, separate this form-only state before
   persisting the Item, then upsert/delete price overrides inside the existing
   item transaction. Reconcile only selected outlets and valid current variant
   IDs; remove overrides when an outlet is removed from the item or a variant is
   deleted. Do not overwrite outlet overrides when a global item/variant price
   is edited.
6. Keep inventory tracking independent. `Inventory::buildDataFromItem()` and
   `updateFromItem()` retain their existing global inventory price purpose;
   outlet overrides must not be copied into or erased by inventory operations.

## POS sync and API contract

7. Add `ItemOutletPriceResource` and list/show controller endpoints in both
   `routes/v1/api.php` and `routes/v2/api.php`, following the existing
   item-outlet resource pattern. Support `last-sync-at` so offline POS clients
   receive incremental changes.
8. Register the new model in `config/data-sync.php` and ensure create, update,
   and delete changes are broadcast to the affected outlet. Unlike the existing
   `ItemOutlet` pivot, give the model a stable ULID primary key so the normal
   tracked-model event and deletion paths can address it reliably.
9. Update the POS client/sync consumer (not present in this repository) to
   cache these overrides by `(item_id, outlet_id, variant_key)` and resolve a
   price using the table above before adding a line item. The current API item
   payload continues to supply the global fallback. Coordinate this client
   release before enabling edits in production; otherwise old clients will keep
   using global prices.
10. Leave submitted `sale_items.price` and `receipt_items.price` untouched:
    they are historical price snapshots. An override affects new sales only.

## Verification

1. First execution step: run GitNexus upstream impact analysis for the affected
   item sync/resource and data-sync symbols, report any HIGH/CRITICAL risk, and
   re-run graph-change analysis before commit. The current CLI returned no
   output during planning, so a usable GitNexus result must be obtained before
   editing rather than treating it as an all-clear.
2. Add model tests for simple and variant resolution, inheritance, fixed zero,
   open-price null fallback, uniqueness, and removal of an override.
3. Add Feature tests for the endpoint/resource, `last-sync-at`, isolation by
   outlet, and data-sync events. Follow
   `tests/Feature/InventoryOutletSyncTest.php` and
   `tests/Feature/InventoryOutletThresholdBroadcastTest.php` for event testing.
4. Add Filament page tests for create/edit persistence, switching an override
   back to global, deselecting an outlet, and deleting a variant.
5. Run the targeted test set, then the relevant full Feature suite. Validate
   with a POS client at two outlets: one inherits, one overrides; repeat for a
   variant and for an open-price item. Confirm existing receipt/sale line prices
   remain unchanged.
