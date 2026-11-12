# Combo & Bundling POS API

**Backend prefix:** `/api/v2`  
**Authentication:** Staff/POS Sanctum bearer token  
**Last updated:** 11 November 2026

This guide covers the Combo & Bundling configuration that POS downloads and
the sale data that POS uploads. Combo configuration is managed in Back Office;
POS only reads that configuration and records sales.

## 1. Data model

```text
Item (the combo product)
  packaging_enabled = true
  price = price charged to the customer

ItemPackagingSet (one required choice group)
  item_id = combo item ID
  name = e.g. "Pasta"
  selection_count = e.g. 2

ItemPackagingSetItem (an allowed choice)
  item_packaging_set_id = set ID
  unit_item_id = selectable item ID
```

For example, a Western Combo may have a `Pasta` set requiring two choices and
a `Drinks` set requiring one choice.

## 2. Authentication and response envelope

Every request below requires the active POS/staff token:

```http
Authorization: Bearer {pos-token}
Accept: application/json
```

Successful list responses use the existing paginated envelope:

```json
{
    "is_success": true,
    "status_code": 200,
    "message": null,
    "data": [],
    "errors": null,
    "paginator": {
        "total": 0,
        "count": 0,
        "lastPage": 1,
        "perPage": 10
    }
}
```

Use `take` to choose the page size. Continue through every page before using a
new Combo configuration.

## 3. Download Combo configuration

### 3.1 Items

```http
GET /api/v2/items/list?take=100
last-sync-at: 2026-11-11T00:00:00Z
```

POS identifies a combo when the item response contains:

```json
{
    "id": "combo-western",
    "name": "Western Combo",
    "price": "28.00",
    "packaging_enabled": true
}
```

`last-sync-at` is optional for the item endpoint. A combo is sold at the combo
item's own price, not the price of its choices. When a registered choice has
`variants_enabled: true`, POS parses that item's JSON-encoded
`variant_option_json` to ask the customer for a variant; the chosen variant does
not change the combo price.

### 3.2 Sets

```http
GET /api/v2/item-packaging-sets/list?take=100
```

Each record describes one required group:

```json
{
    "id": "set-pasta",
    "item_id": "combo-western",
    "name": "Pasta",
    "selection_count": 2,
    "order_column": 0
}
```

### 3.3 Allowed choices

```http
GET /api/v2/item-packaging-set-items/list?take=100
```

Each record registers one selectable item under a set:

```json
{
    "id": "choice-bolognese",
    "item_packaging_set_id": "set-pasta",
    "unit_item_id": "pasta-bolognese"
}
```

### 3.4 Sync detection

```http
POST /api/v2/sync/check
Content-Type: application/json
```

Send the normal last-sync timestamps for all tracked models. POS must include
`Item`, `ItemPackagingSet`, and `ItemPackagingSetItem`. If the response lists
one of these models in `data.models_to_sync`, refresh the matching endpoint(s).

The set and choice list endpoints currently return their full paginated data,
so POS should replace its local cached set/choice data after a refresh. Apply
the existing deleted-model sync feed as usual to remove deleted records.

## 4. POS selection rules

Before adding a combo to an order, POS must:

1. Load every set whose `item_id` matches the combo.
2. Show only choices registered under that set.
3. Require exactly `selection_count` selected items for each set.
4. For a selected item with `variants_enabled: true`, require one variant from
   its `variant_option_json`.
5. Save the selections with the sale item as shown below.

POS must not create or update `ItemPackagingSet` or `ItemPackagingSetItem` via
pending changes. They are outbound-only Back Office configuration.

## 5. Record a Combo sale

Use the existing pending-changes endpoint. There is no additional Combo write
endpoint:

```http
POST /api/v2/sync/pending-changes
Content-Type: application/json
```

Submit the combo as one normal `SaleItem`. Its `item_id` is the combo item ID;
the selections are stored in `packaging_selection_json`.

```json
{
    "changes": [
        {
            "id": "local-change-uuid",
            "model_name": "SaleItem",
            "model_id": "sale-item-western-combo",
            "operation": "created",
            "data": "{\"id\":\"sale-item-western-combo\",\"sale_id\":\"sale-123\",\"item_id\":\"combo-western\",\"price\":\"28.00\",\"quantity\":\"1\",\"packaging_selection_json\":[{\"item_packaging_set_id\":\"set-pasta\",\"choices\":[{\"unit_item_id\":\"pasta-bolognese\",\"variant_option_id\":\"spaghetti\"},{\"unit_item_id\":\"pasta-mac-cheese\"}]},{\"item_packaging_set_id\":\"set-drinks\",\"choices\":[{\"unit_item_id\":\"drink-orange\"}]}],\"created_at\":\"2026-11-11T10:00:00Z\",\"updated_at\":\"2026-11-11T10:00:00Z\"}"
        }
    ]
}
```

`data` is a JSON string because this is the existing pending-changes contract.
`packaging_selection_json` is an array when decoded, with this shape:

```json
[
    {
        "item_packaging_set_id": "set-pasta",
        "choices": [
            {
                "unit_item_id": "pasta-bolognese",
                "variant_option_id": "spaghetti"
            },
            {
                "unit_item_id": "pasta-mac-cheese"
            }
        ]
    }
]
```

For an edited or voided order, send the usual `SaleItem` `updated` or `deleted`
pending change, including the current selection snapshot when updating.

## 6. Read tracked sales

```http
GET /api/v2/sale-items/list?take=100
```

The existing sale-item API now returns `packaging_selection_json` as a JSON
string, consistent with `modifier_json` and `variant_option_json`:

```json
{
    "id": "sale-item-western-combo",
    "item_id": "combo-western",
    "quantity": "1.000",
    "price": "28.00",
    "packaging_selection_json": "[{\"item_packaging_set_id\":\"set-pasta\",\"choices\":[{\"unit_item_id\":\"pasta-bolognese\",\"variant_option_id\":\"spaghetti\"}]}]"
}
```

## 7. Reporting behavior

- **Combo revenue and quantity:** group `SaleItem` records by the combo
  `item_id`. A Western Combo sold once is one Western Combo sale.
- **Choice usage:** parse `packaging_selection_json` and count each
  `unit_item_id`. This reports how often Bolognese, Mac & Cheese, or a drink
  was selected inside a combo.
- **Standalone item sales:** remain their own `SaleItem` records.

Do not create extra `SaleItem` rows for combo choices. Doing so would
double-count revenue and item sales.

## 8. Deployment checklist

- [ ] Run database migrations. This adds `sale_items.packaging_selection_json`.
- [ ] Update POS to download the item, set, and set-choice feeds.
- [ ] Validate every set's required selection count before checkout.
- [ ] Include the selection snapshot in every combo `SaleItem` pending change.
- [ ] Update sales reports to aggregate selection snapshots when choice usage is needed.

Component-item inventory is not deducted automatically by this contract. If
selected items must consume stock, POS inventory handling needs a separate,
explicit inventory transaction for each selected component.
